<?php

class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function signup(): void
    {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $mobile = trim($_POST['mobile'] ?? '');
        $nid = trim($_POST['nid'] ?? '');
        $dob = trim($_POST['dob'] ?? '');

        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 100 || strlen($password) < 6 || strlen($password) > 72
            || strlen($nid) > 20 || !valid_optional_date($dob)) {
            finish_action('signup', 'Enter valid account details and a password between 6 and 72 bytes.', 'error');
        }
        if ($mobile !== '' && !preg_match('/^\d{11}$/', $mobile)) {
            finish_action('signup', 'Mobile number must be 11 digits.', 'error');
        }
        if ($this->users->findByEmail($email)) {
            finish_action('signup', 'That email address is already registered.', 'error');
        }

        $profileImage = store_upload('profile_image', 'profiles');
        try {
            $this->users->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'mobile' => $mobile,
                'nid' => $nid,
                'dob' => $dob,
                'role' => 'citizen',
                'profile_image' => $profileImage,
            ]);
        } catch (Throwable $error) {
            delete_stored_upload($profileImage);
            if ($error instanceof PDOException && $error->getCode() === '23000') {
                finish_action('signup', 'That email address is already registered.', 'error');
            }
            throw $error;
        }

        finish_action('login', 'Your account is ready. Please log in.');
    }

    public function setupAdmin(): void
    {
        if (current_user()) {
            redirect_to('dashboard');
        }

        $expectedToken = admin_setup_token();
        if (strlen($expectedToken) < 32 || $this->users->hasAdmin()) {
            http_response_code(404);
            render('not-found', ['title' => 'Page not found — CityFix']);
            exit;
        }

        $submittedToken = $_POST['setup_token'] ?? '';
        if (!is_string($submittedToken) || !hash_equals($expectedToken, $submittedToken)) {
            finish_action('setup-admin', 'The setup token is incorrect.', 'error');
        }

        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $passwordConfirmation = is_string($_POST['password_confirmation'] ?? null)
            ? $_POST['password_confirmation'] : '';

        if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 100 || strlen($password) < 12 || strlen($password) > 72
            || $password !== $passwordConfirmation) {
            finish_action(
                'setup-admin',
                'Enter a valid name and email, and use a matching password between 12 and 72 bytes.',
                'error'
            );
        }
        if ($this->users->findByEmail($email)) {
            finish_action('setup-admin', 'That email address is already registered.', 'error');
        }

        try {
            $created = $this->users->createFirstAdmin([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'mobile' => '',
                'nid' => '',
                'dob' => '',
                'role' => 'admin',
            ]);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                finish_action('setup-admin', 'That email address is already registered.', 'error');
            }
            throw $error;
        }
        if (!$created) {
            http_response_code(404);
            render('not-found', ['title' => 'Page not found — CityFix']);
            exit;
        }

        finish_action('login', 'Your administrator account is ready. Sign in as Administrator.');
    }

    public function login(): void
    {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $role = is_string($_POST['role'] ?? null) ? trim($_POST['role']) : '';
        $rateLimitKey = login_rate_limit_fingerprint($email);
        if ($this->users->isLoginRateLimited($rateLimitKey)) {
            finish_action('login', 'Too many failed sign-in attempts. Please wait 15 minutes and try again.', 'error');
        }

        $user = $this->users->findByEmail($email);

        $passwordMatches = $user
            && strlen($password) <= 72
            && password_verify($password, $user['password']);
        if ($user && !$passwordMatches) {
            $storedPassword = (string) $user['password'];
            $passwordInfo = password_get_info($storedPassword);
            $isPasswordHash = isset($passwordInfo['algo'])
                && $passwordInfo['algo'] !== null
                && $passwordInfo['algo'] !== false;

            if (!$isPasswordHash && strlen($password) <= 72 && hash_equals($storedPassword, $password)) {
                $this->users->changePassword((int) $user['id'], $password);
                $passwordMatches = true;
            }
        }

        if (!$user || !$passwordMatches || $user['role'] !== $role) {
            $this->users->recordFailedLogin($rateLimitKey);
            finish_action('login', 'Email, password, or account type is incorrect.', 'error');
        }
        if ((int) $user['is_blocked'] === 1) {
            $this->users->recordFailedLogin($rateLimitKey);
            finish_action('login', 'This account is blocked. Please contact an administrator.', 'error');
        }

        $this->users->clearFailedLogins($rateLimitKey);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        if (!empty($_POST['remember'])) {
            $cookiePath = session_get_cookie_params()['path'] ?: '/';
            setcookie(session_name(), session_id(), [
                'expires' => time() + 7 * 24 * 60 * 60,
                'path' => $cookiePath,
                'secure' => secure_cookie_flag(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        set_flash('Welcome back, ' . $user['name'] . '.');
        redirect_to('dashboard');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
        redirect_to('home');
    }

    public function updateProfile(): void
    {
        $user = require_login();
        $name = trim($_POST['name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        if ($name === '' || strlen($name) > 100
            || ($mobile !== '' && !preg_match('/^\d{11}$/', $mobile))
            || !valid_optional_date($dob)) {
            finish_action('dashboard', 'Enter a name and a valid 11-digit mobile number.', 'error', ['tab' => 'profile']);
        }

        $profileImage = store_upload('profile_image', 'profiles');
        try {
            $updated = $this->users->updateProfile((int) $user['id'], [
                'name' => $name,
                'mobile' => $mobile,
                'dob' => $dob,
                'profile_image' => $profileImage,
            ]);
        } catch (Throwable $error) {
            delete_stored_upload($profileImage);
            throw $error;
        }
        if ($updated === null) {
            delete_stored_upload($profileImage);
            finish_action('dashboard', 'Your profile could not be updated.', 'error', ['tab' => 'profile']);
        }
        delete_stored_upload($updated['old_image'] ?? null);
        $_SESSION['user']['name'] = $name;

        finish_action('dashboard', 'Your profile was updated.', 'success', ['tab' => 'profile']);
    }

    public function changePassword(): void
    {
        $user = require_login();
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $hash = $this->users->passwordHash((int) $user['id']);

        if (!$hash || !password_verify($current, $hash)) {
            finish_action('dashboard', 'Your current password is incorrect.', 'error', ['tab' => 'profile']);
        }
        if (strlen($new) < 6 || strlen($new) > 72 || $new !== $confirm || $new === $current) {
            finish_action('dashboard', 'Choose a different password between 6 and 72 bytes and confirm it.', 'error', ['tab' => 'profile']);
        }

        $this->users->changePassword((int) $user['id'], $new);
        finish_action('dashboard', 'Your password was changed.', 'success', ['tab' => 'profile']);
    }
}
