<?php

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = database();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, email, mobile, nid, dob, role, profile_image, is_blocked, created_at
             FROM users WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function create(array $user): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO users (name, email, password, mobile, nid, dob, role, profile_image)
             VALUES (:name, :email, :password, :mobile, :nid, :dob, :role, :profile_image)'
        );
        $statement->execute([
            'name' => $user['name'],
            'email' => $user['email'],
            'password' => password_hash($user['password'], PASSWORD_DEFAULT),
            'mobile' => $user['mobile'] ?: null,
            'nid' => $user['nid'] ?: null,
            'dob' => $user['dob'] ?: null,
            'role' => $user['role'] ?? 'citizen',
            'profile_image' => $user['profile_image'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $profile): ?array
    {
        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare('SELECT profile_image FROM users WHERE id = ? FOR UPDATE');
            $find->execute([$id]);
            $existingImage = $find->fetchColumn();
            if ($existingImage === false) {
                $this->db->commit();
                return null;
            }

            $newImage = $profile['profile_image'] ?? null;
            $oldImage = $newImage !== null && $existingImage !== $newImage
                ? (is_string($existingImage) ? $existingImage : null)
                : null;
            $sql = 'UPDATE users SET name = :name, mobile = :mobile, dob = :dob';
            $values = [
                'name' => $profile['name'],
                'mobile' => $profile['mobile'] ?: null,
                'dob' => $profile['dob'] ?: null,
                'id' => $id,
            ];
            if (!empty($newImage)) {
                $sql .= ', profile_image = :profile_image';
                $values['profile_image'] = $newImage;
            }
            $sql .= ' WHERE id = :id';

            $statement = $this->db->prepare($sql);
            $statement->execute($values);
            $this->db->commit();

            return ['old_image' => $oldImage];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function changePassword(int $id, string $password): void
    {
        $statement = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $statement->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function passwordHash(int $id): ?string
    {
        $statement = $this->db->prepare('SELECT password FROM users WHERE id = ?');
        $statement->execute([$id]);
        $password = $statement->fetchColumn();

        return $password === false ? null : $password;
    }

    public function listByRole(string $role): array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, email, mobile, nid, dob, role, is_blocked, created_at
             FROM users WHERE role = ? ORDER BY name'
        );
        $statement->execute([$role]);

        return $statement->fetchAll();
    }

    public function updateUser(int $id, array $user): void
    {
        $statement = $this->db->prepare(
            'UPDATE users SET name = ?, email = ?, mobile = ?, nid = ?, dob = ?, role = ? WHERE id = ?'
        );
        $statement->execute([
            $user['name'], $user['email'], $user['mobile'] ?: null,
            $user['nid'] ?: null, $user['dob'] ?: null, $user['role'], $id,
        ]);
    }

    public function setBlocked(int $id, bool $blocked): void
    {
        $statement = $this->db->prepare('UPDATE users SET is_blocked = ? WHERE id = ?');
        $statement->execute([$blocked ? 1 : 0, $id]);
    }

    public function delete(int $id): ?array
    {
        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare('SELECT profile_image FROM users WHERE id = ? FOR UPDATE');
            $find->execute([$id]);
            $profileImage = $find->fetchColumn();
            if ($profileImage === false) {
                $this->db->commit();
                return null;
            }

            $findIssues = $this->db->prepare('SELECT image FROM issues WHERE user_id = ? FOR UPDATE');
            $findIssues->execute([$id]);
            $images = $findIssues->fetchAll(PDO::FETCH_COLUMN);

            $statement = $this->db->prepare('DELETE FROM users WHERE id = ?');
            $statement->execute([$id]);
            if ($statement->rowCount() !== 1) {
                $this->db->rollBack();
                return null;
            }
            $this->db->commit();

            $uploads = [];
            if (is_string($profileImage) && $profileImage !== '') {
                $uploads[] = $profileImage;
            }
            foreach ($images as $image) {
                if (is_string($image) && $image !== '') {
                    $uploads[] = $image;
                }
            }

            return $uploads;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function statistics(): array
    {
        $users = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(role = "citizen") AS citizens,
                    SUM(role = "authority") AS authorities,
                    SUM(role = "admin") AS admins,
                    SUM(is_blocked = 1) AS blocked
             FROM users'
        )->fetch();

        return $users ?: [];
    }

    public function hasAdmin(): bool
    {
        return $this->countAdmins() > 0;
    }

    public function createFirstAdmin(array $user): bool
    {
        $databaseName = (string) $this->db->query('SELECT DATABASE()')->fetchColumn();
        $lockName = 'cityfix:first-admin:' . substr(hash('sha256', $databaseName), 0, 40);
        $lock = $this->db->prepare('SELECT GET_LOCK(?, 5)');
        $lock->execute([$lockName]);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Could not acquire the initial administrator setup lock.');
        }

        try {
            if ($this->hasAdmin()) {
                return false;
            }
            $this->create($user);
            return true;
        } finally {
            $release = $this->db->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
            if ((int) $release->fetchColumn() !== 1) {
                error_log('Could not release the initial administrator setup lock.');
            }
        }
    }

    public function countAdmins(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users WHERE role = "admin"')->fetchColumn();
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM users WHERE role = "admin" AND is_blocked = 0'
        )->fetchColumn();
    }

    public function isLoginRateLimited(string $fingerprint): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM auth_rate_limits
             WHERE fingerprint = ? AND blocked_until > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        $statement->execute([$fingerprint]);

        return $statement->fetchColumn() !== false;
    }

    public function recordFailedLogin(string $fingerprint): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO auth_rate_limits (fingerprint, attempts, window_started_at, blocked_until, updated_at)
             VALUES (?, 1, CURRENT_TIMESTAMP, NULL, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE
               blocked_until = IF(
                 window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE),
                 NULL,
                 IF(attempts + 1 >= 10, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE), blocked_until)
               ),
               attempts = IF(
                 window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE),
                 1,
                 attempts + 1
               ),
               window_started_at = IF(
                 window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE),
                 CURRENT_TIMESTAMP,
                 window_started_at
               ),
               updated_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([$fingerprint]);
        $this->db->exec(
            'DELETE FROM auth_rate_limits
             WHERE updated_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 DAY)
             LIMIT 100'
        );
    }

    public function clearFailedLogins(string $fingerprint): void
    {
        $statement = $this->db->prepare('DELETE FROM auth_rate_limits WHERE fingerprint = ?');
        $statement->execute([$fingerprint]);
    }
}
