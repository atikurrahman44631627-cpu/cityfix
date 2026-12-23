<?php

class IssueController
{
    private IssueModel $issues;

    public function __construct()
    {
        $this->issues = new IssueModel();
    }

    public function create(): void
    {
        $user = require_role(['citizen']);
        $issue = $this->readIssue();
        $issue['image'] = store_upload('image', 'issues');
        try {
            $this->issues->create((int) $user['id'], $issue);
        } catch (Throwable $error) {
            delete_stored_upload($issue['image']);
            throw $error;
        }
        finish_action('dashboard', 'Your report was submitted for review.', 'success', ['tab' => 'uploads']);
    }

    public function updateOwn(): void
    {
        $user = require_role(['citizen']);
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1) {
            finish_action('dashboard', 'The report was not found or could not be updated.', 'error', ['tab' => 'uploads']);
        }
        $issue = $this->readIssue();
        $issue['image'] = store_upload('image', 'issues');
        try {
            $updated = $this->issues->updateOwn($id, (int) $user['id'], $issue);
        } catch (Throwable $error) {
            delete_stored_upload($issue['image']);
            throw $error;
        }
        if ($updated === null) {
            delete_stored_upload($issue['image']);
            finish_action('dashboard', 'The report was not found or could not be updated.', 'error', ['tab' => 'uploads']);
        }
        delete_stored_upload($updated['old_image'] ?? null);
        finish_action('dashboard', 'Your report was updated.', 'success', ['tab' => 'uploads']);
    }

    public function updateStaff(): void
    {
        require_role(['admin', 'authority']);
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1) {
            finish_action('dashboard', 'The report could not be updated.', 'error', ['tab' => 'issues']);
        }

        $issue = $this->readIssue();
        $issue['image'] = store_upload('image', 'issues');
        try {
            $updated = $this->issues->updateStaff($id, $issue);
        } catch (Throwable $error) {
            delete_stored_upload($issue['image']);
            throw $error;
        }
        if ($updated !== null) {
            delete_stored_upload($updated['old_image'] ?? null);
        } else {
            delete_stored_upload($issue['image']);
        }

        finish_action(
            'dashboard',
            $updated
                ? 'Report details saved. Any content changes returned the report to Pending and cleared its votes.'
                : 'The report could not be updated.',
            $updated ? 'success' : 'error',
            ['tab' => 'issues']
        );
    }

    public function deleteOwn(): void
    {
        $user = require_role(['citizen', 'admin']);
        $id = (int) ($_POST['id'] ?? 0);
        $ownerId = $user['role'] === 'admin' ? null : (int) $user['id'];
        $deletedIssue = $id > 0 ? $this->issues->delete($id, $ownerId) : null;
        $deleted = $deletedIssue !== null;
        if ($deleted) {
            delete_stored_upload($deletedIssue['image'] ?? null);
        }

        if (is_ajax_request()) {
            json_response(['success' => $deleted, 'message' => $deleted ? 'Report deleted.' : 'Report not found.'], $deleted ? 200 : 404);
        }
        $tab = $user['role'] === 'admin' ? 'issues' : 'uploads';
        finish_action('dashboard', $deleted ? 'Report deleted.' : 'Report not found.', $deleted ? 'success' : 'error', ['tab' => $tab]);
    }

    public function updateStatus(): void
    {
        $user = require_role(['admin', 'authority']);
        $id = (int) ($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $allowed = ['pending', 'reviewed', 'resolved', 'rejected'];
        $allowedCurrentStatuses = null;
        if ($user['role'] === 'authority') {
            $allowedCurrentStatuses = [
                'reviewed' => ['pending'],
                'rejected' => ['pending'],
                'resolved' => ['reviewed'],
            ][$status] ?? [];
        }
        $updated = $id > 0 && in_array($status, $allowed, true)
            && $this->issues->updateStatus($id, $status, $allowedCurrentStatuses);

        finish_action('dashboard', $updated ? 'Report status updated.' : 'The report could not be updated.', $updated ? 'success' : 'error', ['tab' => 'issues']);
    }

    private function readIssue(): array
    {
        $issue = [
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
        ];
        if ($issue['title'] === '' || $issue['description'] === '' || $issue['location'] === '') {
            finish_action('dashboard', 'Please complete the report title, description, and location.', 'error');
        }
        if (strlen($issue['title']) > 200 || strlen($issue['location']) > 255) {
            finish_action('dashboard', 'Keep the report title under 200 characters and location under 255 characters.', 'error');
        }

        return $issue;
    }
}
