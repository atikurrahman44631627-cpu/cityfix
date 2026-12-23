<?php

class AnnouncementController
{
    public function create(): void
    {
        $user = require_role(['admin', 'authority']);
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($title === '' || $message === '' || strlen($title) > 200) {
            finish_action('dashboard', 'Enter an announcement title (up to 200 characters) and message.', 'error', ['tab' => 'announcements']);
        }

        (new AnnouncementModel())->create((int) $user['id'], $title, $message);
        finish_action('dashboard', 'Your announcement was published.', 'success', ['tab' => 'announcements']);
    }

    public function delete(): void
    {
        require_role(['admin']);
        $deleted = (new AnnouncementModel())->delete((int) ($_POST['id'] ?? 0));
        if (is_ajax_request()) {
            json_response([
                'success' => $deleted,
                'message' => $deleted ? 'Announcement deleted.' : 'Announcement not found.',
            ], $deleted ? 200 : 404);
        }

        finish_action(
            'dashboard',
            $deleted ? 'Announcement deleted.' : 'Announcement not found.',
            $deleted ? 'success' : 'error',
            ['tab' => 'announcements']
        );
    }

    public function update(): void
    {
        require_role(['admin']);
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($id < 1 || $title === '' || $message === '' || strlen($title) > 200) {
            finish_action('dashboard', 'Enter a title (up to 200 characters) and message.', 'error', ['tab' => 'announcements']);
        }

        $updated = (new AnnouncementModel())->update($id, $title, $message);
        finish_action(
            'dashboard',
            $updated ? 'Announcement updated.' : 'Announcement not found.',
            $updated ? 'success' : 'error',
            ['tab' => 'announcements']
        );
    }
}
