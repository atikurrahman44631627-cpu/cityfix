<?php

class AdminController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function saveUser(): void
    {
        require_role(['admin']);
        $id = (int) ($_POST['id'] ?? 0);
        $role = trim($_POST['role'] ?? 'citizen');
        $user = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'mobile' => trim($_POST['mobile'] ?? ''),
            'nid' => trim($_POST['nid'] ?? ''),
            'dob' => trim($_POST['dob'] ?? ''),
            'role' => $role,
            'password' => $_POST['password'] ?? '',
        ];

        if ($user['name'] === '' || strlen($user['name']) > 100
            || !filter_var($user['email'], FILTER_VALIDATE_EMAIL) || strlen($user['email']) > 100
            || ($user['mobile'] !== '' && !preg_match('/^\d{11}$/', $user['mobile']))
            || strlen($user['nid']) > 20 || !valid_optional_date($user['dob'])
            || !in_array($role, ['citizen', 'authority', 'admin'], true)) {
            finish_action('dashboard', 'Enter valid user details, an optional 11-digit mobile number, and account type.', 'error', ['tab' => 'users']);
        }
        if ($id > 0) {
            $existingUser = $this->users->findById($id);
            if (!$existingUser) {
                finish_action('dashboard', 'Account not found.', 'error', ['tab' => 'users']);
            }
            $userWithEmail = $this->users->findByEmail($user['email']);
            if ($userWithEmail && (int) $userWithEmail['id'] !== $id) {
                finish_action('dashboard', 'That email address is already registered.', 'error', ['tab' => 'users']);
            }
            if ($existingUser['role'] === 'admin' && $role !== 'admin' && $this->users->countAdmins() <= 1) {
                finish_action('dashboard', 'At least one administrator must remain.', 'error', ['tab' => 'users']);
            }
            try {
                $this->users->updateUser($id, $user);
            } catch (PDOException $error) {
                if ($error->getCode() === '23000') {
                    finish_action('dashboard', 'That email address is already registered.', 'error', ['tab' => 'users']);
                }
                throw $error;
            }
            $message = 'Account details updated.';
        } else {
            if (strlen($user['password']) < 12 || strlen($user['password']) > 72) {
                finish_action('dashboard', 'New account passwords must be 12 to 72 bytes.', 'error', ['tab' => 'users']);
            }
            if ($this->users->findByEmail($user['email'])) {
                finish_action('dashboard', 'That email address is already registered.', 'error', ['tab' => 'users']);
            }
            try {
                $this->users->create($user);
            } catch (PDOException $error) {
                if ($error->getCode() === '23000') {
                    finish_action('dashboard', 'That email address is already registered.', 'error', ['tab' => 'users']);
                }
                throw $error;
            }
            $message = 'Account created.';
        }

        finish_action('dashboard', $message, 'success', ['tab' => 'users', 'role' => $role]);
    }

    public function toggleUser(): void
    {
        $admin = require_role(['admin']);
        $id = (int) ($_POST['id'] ?? 0);
        $blocked = ($_POST['blocked'] ?? '') === '1';
        if ($id < 1 || ($blocked && $id === (int) $admin['id'])) {
            finish_action('dashboard', 'This account cannot be blocked.', 'error', ['tab' => 'users']);
        }
        $targetUser = $this->users->findById($id);
        if (!$targetUser) {
            finish_action('dashboard', 'Account not found.', 'error', ['tab' => 'users']);
        }
        if ($blocked && $targetUser['role'] === 'admin' && (int) $targetUser['is_blocked'] === 0
            && $this->users->countActiveAdmins() <= 1) {
            finish_action('dashboard', 'At least one active administrator must remain.', 'error', ['tab' => 'users']);
        }
        $this->users->setBlocked($id, $blocked);
        finish_action('dashboard', $blocked ? 'Account blocked.' : 'Account unblocked.', 'success', ['tab' => 'users']);
    }

    public function deleteUser(): void
    {
        $admin = require_role(['admin']);
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1 || $id === (int) $admin['id']) {
            finish_action('dashboard', 'You cannot delete your own account.', 'error', ['tab' => 'users']);
        }
        $targetUser = $this->users->findById($id);
        if (!$targetUser) {
            finish_action('dashboard', 'Account not found.', 'error', ['tab' => 'users']);
        }
        if ($targetUser['role'] === 'admin' && $this->users->countAdmins() <= 1) {
            finish_action('dashboard', 'The last administrator cannot be deleted.', 'error', ['tab' => 'users']);
        }
        $removedUploads = $this->users->delete($id);
        if ($removedUploads === null) {
            finish_action('dashboard', 'Account could not be deleted.', 'error', ['tab' => 'users']);
        }
        foreach ($removedUploads as $upload) {
            delete_stored_upload($upload);
        }
        if (is_ajax_request()) {
            json_response(['success' => true, 'message' => 'Account and its related records deleted.']);
        }

        finish_action('dashboard', 'Account and its related records deleted.', 'success', ['tab' => 'users']);
    }
}
