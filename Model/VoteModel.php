<?php

class VoteModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = database();
    }

    public function toggle(int $issueId, int $userId, string $vote): ?array
    {
        $this->db->beginTransaction();
        try {
            $issue = $this->db->prepare('SELECT user_id, status FROM issues WHERE id = ? FOR UPDATE');
            $issue->execute([$issueId]);
            $report = $issue->fetch();
            if (!$report || (int) $report['user_id'] === $userId
                || !in_array($report['status'], ['reviewed', 'resolved'], true)) {
                $this->db->commit();
                return null;
            }

            $find = $this->db->prepare('SELECT id, vote FROM votes WHERE issue_id = ? AND user_id = ? FOR UPDATE');
            $find->execute([$issueId, $userId]);
            $existing = $find->fetch();

            if ($existing && $existing['vote'] === $vote) {
                $delete = $this->db->prepare('DELETE FROM votes WHERE id = ?');
                $delete->execute([$existing['id']]);
                $message = 'Your vote was removed.';
                $userVote = null;
            } elseif ($existing) {
                $update = $this->db->prepare('UPDATE votes SET vote = ? WHERE id = ?');
                $update->execute([$vote, $existing['id']]);
                $message = 'Your vote was updated.';
                $userVote = $vote;
            } else {
                $insert = $this->db->prepare('INSERT INTO votes (issue_id, user_id, vote) VALUES (?, ?, ?)');
                $insert->execute([$issueId, $userId, $vote]);
                $message = 'Your vote was recorded.';
                $userVote = $vote;
            }

            $counts = $this->db->prepare(
                "SELECT SUM(CASE WHEN vote = 'up' THEN 1 ELSE 0 END) AS upvotes,
                        SUM(CASE WHEN vote = 'down' THEN 1 ELSE 0 END) AS downvotes
                 FROM votes WHERE issue_id = ?"
            );
            $counts->execute([$issueId]);
            $totals = $counts->fetch();

            $this->db->commit();

            return [
                'message' => $message,
                'user_vote' => $userVote,
                'upvotes' => (int) ($totals['upvotes'] ?? 0),
                'downvotes' => (int) ($totals['downvotes'] ?? 0),
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
