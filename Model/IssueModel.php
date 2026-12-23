<?php

class IssueModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = database();
    }

    public function publicIssues(string $search = '', string $sort = 'latest', int $userId = 0): array
    {
        $order = [
            'latest' => 'i.created_at DESC',
            'upvotes' => 'upvotes DESC, i.created_at DESC',
            'downvotes' => 'downvotes DESC, i.created_at DESC',
        ][$sort] ?? 'i.created_at DESC';
        $sql = $this->baseQuery($userId) . " WHERE i.status IN ('reviewed', 'resolved')";
        $values = [];
        if ($search !== '') {
            $sql .= ' AND (i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)';
            $term = '%' . $search . '%';
            $values = [$term, $term, $term];
        }
        $sql .= " GROUP BY i.id ORDER BY {$order}";

        $statement = $this->db->prepare($sql);
        $statement->execute($values);
        return $statement->fetchAll();
    }

    public function mine(int $userId): array
    {
        $statement = $this->db->prepare(
            $this->baseQuery($userId) . ' WHERE i.user_id = ? GROUP BY i.id ORDER BY i.created_at DESC'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    public function manage(string $status = '', string $location = ''): array
    {
        $sql = $this->baseQuery(0) . ' WHERE 1 = 1';
        $values = [];
        if ($status !== '') {
            $sql .= ' AND i.status = ?';
            $values[] = $status;
        }
        if ($location !== '') {
            $sql .= ' AND i.location LIKE ?';
            $values[] = '%' . $location . '%';
        }
        $sql .= ' GROUP BY i.id ORDER BY i.created_at DESC';

        $statement = $this->db->prepare($sql);
        $statement->execute($values);
        return $statement->fetchAll();
    }

    private function baseQuery(int $userId): string
    {
        return "SELECT i.*, u.name AS author_name,
                       SUM(CASE WHEN v.vote = 'up' THEN 1 ELSE 0 END) AS upvotes,
                       SUM(CASE WHEN v.vote = 'down' THEN 1 ELSE 0 END) AS downvotes,
                       MAX(CASE WHEN my_vote.user_id IS NOT NULL THEN my_vote.vote END) AS user_vote
                FROM issues i
                JOIN users u ON u.id = i.user_id
                LEFT JOIN votes v ON v.issue_id = i.id
                LEFT JOIN votes my_vote ON my_vote.issue_id = i.id AND my_vote.user_id = " . (int) $userId;
    }

    public function create(int $userId, array $issue): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO issues (user_id, title, description, location, image, status)
             VALUES (?, ?, ?, ?, ?, "pending")'
        );
        $statement->execute([
            $userId, $issue['title'], $issue['description'],
            $issue['location'], $issue['image'],
        ]);
    }

    public function updateOwn(int $id, int $userId, array $issue): ?array
    {
        return $this->updateContent($id, $issue, $userId);
    }

    public function updateStaff(int $id, array $issue): ?array
    {
        return $this->updateContent($id, $issue, null);
    }

    private function updateContent(int $id, array $issue, ?int $ownerId): ?array
    {
        $this->db->beginTransaction();
        try {
            $ownerCondition = $ownerId === null ? '' : ' AND user_id = ?';
            $find = $this->db->prepare(
                'SELECT title, description, location, image FROM issues WHERE id = ?'
                . $ownerCondition . ' FOR UPDATE'
            );
            $find->execute($ownerId === null ? [$id] : [$id, $ownerId]);
            $existing = $find->fetch();
            if (!$existing) {
                $this->db->commit();
                return null;
            }

            $image = $issue['image'] ?? null;
            $changed = $existing['title'] !== $issue['title']
                || $existing['description'] !== $issue['description']
                || $existing['location'] !== $issue['location']
                || ($image !== null && $existing['image'] !== $image);
            if (!$changed) {
                $this->db->commit();
                return ['old_image' => null];
            }

            $update = $this->db->prepare(
                "UPDATE issues
                 SET title = ?, description = ?, location = ?, image = COALESCE(?, image), status = 'pending'
                 WHERE id = ?" . $ownerCondition
            );
            $values = [$issue['title'], $issue['description'], $issue['location'], $image, $id];
            if ($ownerId !== null) {
                $values[] = $ownerId;
            }
            $update->execute($values);

            $deleteVotes = $this->db->prepare('DELETE FROM votes WHERE issue_id = ?');
            $deleteVotes->execute([$id]);
            $this->db->commit();

            return [
                'old_image' => $image !== null && $existing['image'] !== $image
                    ? (is_string($existing['image']) ? $existing['image'] : null)
                    : null,
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function updateStatus(
        int $id,
        string $status,
        ?array $allowedCurrentStatuses = null
    ): bool {
        if ($allowedCurrentStatuses !== null) {
            $current = $this->db->prepare('SELECT status FROM issues WHERE id = ?');
            $current->execute([$id]);
            $currentStatus = $current->fetchColumn();
            if ($currentStatus === false) {
                return false;
            }
            if ($currentStatus === $status) {
                return true;
            }
            if (!in_array($currentStatus, $allowedCurrentStatuses, true)) {
                return false;
            }
        }

        $where = ' WHERE id = ?';
        $values = [];
        if ($allowedCurrentStatuses !== null) {
            if (!$allowedCurrentStatuses) {
                return false;
            }
            $where .= ' AND status IN (' . implode(', ', array_fill(0, count($allowedCurrentStatuses), '?')) . ')';
            $values = $allowedCurrentStatuses;
        }
        $statement = $this->db->prepare('UPDATE issues SET status = ?' . $where);
        $statement->execute([$status, $id, ...$values]);

        if ($statement->rowCount() > 0) {
            return true;
        }

        $check = $this->db->prepare('SELECT status FROM issues WHERE id = ?');
        $check->execute([$id]);
        return $check->fetchColumn() === $status;
    }

    public function delete(int $id, ?int $ownerId = null): ?array
    {
        $this->db->beginTransaction();
        try {
            $ownerCondition = $ownerId === null ? '' : ' AND user_id = ?';
            $find = $this->db->prepare(
                'SELECT image FROM issues WHERE id = ?' . $ownerCondition . ' FOR UPDATE'
            );
            $find->execute($ownerId === null ? [$id] : [$id, $ownerId]);
            $image = $find->fetchColumn();
            if ($image === false) {
                $this->db->commit();
                return null;
            }

            $delete = $this->db->prepare('DELETE FROM issues WHERE id = ?' . $ownerCondition);
            $delete->execute($ownerId === null ? [$id] : [$id, $ownerId]);
            if ($delete->rowCount() !== 1) {
                $this->db->rollBack();
                return null;
            }
            $this->db->commit();

            return ['image' => is_string($image) ? $image : null];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function statistics(): array
    {
        $statement = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(status = "pending") AS pending,
                    SUM(status = "reviewed") AS reviewed,
                    SUM(status = "resolved") AS resolved,
                    SUM(status = "rejected") AS rejected
             FROM issues'
        );
        return $statement->fetch() ?: [];
    }
}
