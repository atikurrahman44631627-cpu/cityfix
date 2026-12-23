<?php

class AnnouncementModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = database();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT a.*, u.name AS author_name
             FROM announcements a
             JOIN users u ON u.id = a.created_by
             ORDER BY a.created_at DESC'
        )->fetchAll();
    }

    public function create(int $userId, string $title, string $message): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO announcements (title, message, created_by) VALUES (?, ?, ?)'
        );
        $statement->execute([$title, $message, $userId]);
    }

    public function update(int $id, string $title, string $message): bool
    {
        $statement = $this->db->prepare('UPDATE announcements SET title = ?, message = ? WHERE id = ?');
        $statement->execute([$title, $message, $id]);
        if ($statement->rowCount() > 0) {
            return true;
        }

        $check = $this->db->prepare('SELECT id FROM announcements WHERE id = ?');
        $check->execute([$id]);
        return (bool) $check->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM announcements WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM announcements')->fetchColumn();
    }
}
