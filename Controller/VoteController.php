<?php

class VoteController
{
    public function toggle(): void
    {
        $user = require_role(['citizen']);
        $issueId = (int) ($_POST['issue_id'] ?? 0);
        $vote = trim($_POST['vote'] ?? '');
        if ($issueId < 1 || !in_array($vote, ['up', 'down'], true)) {
            if (!is_ajax_request()) {
                finish_action('dashboard', 'Please choose a valid vote.', 'error', ['tab' => 'browse']);
            }
            json_response(['success' => false, 'message' => 'Please choose a valid vote.'], 400);
        }
        $result = (new VoteModel())->toggle($issueId, (int) $user['id'], $vote);
        if ($result === null) {
            if (!is_ajax_request()) {
                finish_action(
                    'dashboard',
                    'You can only vote on reviewed reports from other citizens.',
                    'error',
                    ['tab' => 'browse']
                );
            }
            json_response(['success' => false, 'message' => 'You can only vote on reviewed reports from other citizens.'], 403);
        }

        if (!is_ajax_request()) {
            finish_action('dashboard', $result['message'], 'success', ['tab' => 'browse']);
        }
        json_response(['success' => true] + $result);
    }
}
