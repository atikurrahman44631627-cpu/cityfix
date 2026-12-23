<?php

class InvalidUploadException extends RuntimeException
{
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function valid_optional_date(string $value): bool
{
    if ($value === '') {
        return true;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function secure_cookie_flag(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if (!is_string($host)) {
        return true;
    }

    $host = strtolower(trim($host, '[]'));
    return !in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        && substr($host, -10) !== '.localhost';
}

function login_rate_limit_fingerprint(string $email): string
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!is_string($ipAddress) || !filter_var($ipAddress, FILTER_VALIDATE_IP)) {
        $ipAddress = 'unknown';
    }

    $secret = getenv('APP_SECRET');
    if ($secret === false || $secret === '') {
        $secret = getenv('DB_PASSWORD');
    }
    if ($secret === false || $secret === '') {
        $config = local_config();
        $secret = $config['password'] ?? '';
    }
    if (!is_string($secret) || $secret === '') {
        $secret = ($_SERVER['SERVER_NAME'] ?? 'localhost') . '|' . __FILE__;
    }

    return hash_hmac('sha256', $ipAddress . '|' . strtolower(trim($email)), $secret);
}

function app_url(string $page = 'home', array $params = []): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    $base = $base === '.' ? '' : $base;
    $query = http_build_query(array_merge(['page' => $page], $params));

    return $base . '/index.php?' . $query;
}

function asset_url(string $path): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    $base = $base === '.' ? '' : $base;
    $relativePath = ltrim($path, '/');
    $url = $base . '/public/' . $relativePath;

    if (in_array($relativePath, ['css/style.css', 'js/app.js'], true)) {
        $file = __DIR__ . '/public/' . $relativePath;
        if (is_file($file)) {
            $modifiedAt = filemtime($file);
            $size = filesize($file);
            if ($modifiedAt !== false && $size !== false) {
                $url .= '?v=' . $modifiedAt . '-' . $size;
            }
        }
    }

    return $url;
}

function redirect_to(string $page = 'home', array $params = []): void
{
    header('Location: ' . app_url($page, $params));
    exit;
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Your session expired. Please go back and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('Please log in to continue.', 'error');
        redirect_to('login');
    }

    $freshUser = (new UserModel())->findById((int) $user['id']);
    if (!$freshUser || (int) $freshUser['is_blocked'] === 1) {
        $_SESSION = [];
        session_destroy();
        redirect_to('login');
    }

    $_SESSION['user'] = [
        'id' => (int) $freshUser['id'],
        'name' => $freshUser['name'],
        'email' => $freshUser['email'],
        'role' => $freshUser['role'],
    ];

    return $_SESSION['user'];
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }

    return $user;
}

function store_upload(string $field, string $folder): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidUploadException('The image could not be uploaded. Check the file size and try again.');
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        throw new InvalidUploadException('Images must be 4 MB or smaller.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($extensions[$mime])) {
        throw new InvalidUploadException('Only JPG and PNG images are allowed.');
    }

    $directory = __DIR__ . '/public/uploads/' . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new InvalidUploadException('The image upload folder could not be created.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new InvalidUploadException('The image could not be saved.');
    }

    return 'public/uploads/' . $folder . '/' . $name;
}

function delete_stored_upload(?string $path): void
{
    if ($path === null || $path === '') {
        return;
    }

    if (!preg_match('#\Apublic/uploads/(issues|profiles)/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png)\z#i', $path)) {
        error_log('Skipped cleanup for an unsupported uploaded-file path.');
        return;
    }

    $uploadRoot = realpath(__DIR__ . '/public/uploads');
    $filePath = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
    if ($uploadRoot === false || $filePath === false) {
        return;
    }

    $rootPrefix = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (strncmp($filePath, $rootPrefix, strlen($rootPrefix)) !== 0) {
        error_log('Skipped cleanup for an uploaded file outside the upload directory.');
        return;
    }

    if (is_file($filePath) && !unlink($filePath)) {
        error_log('Unable to remove an obsolete uploaded file.');
    }
}

function show_image(?string $path, string $fallback = 'demo-images/broken-road.jpg'): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    $base = $base === '.' ? '' : $base;
    $path = ltrim($path ?: 'public/' . $fallback, '/');

    if (substr($path, 0, 12) === 'demo-images/') {
        $path = 'public/' . $path;
    }

    if (strpos($path, 'public/demo-images/') === 0 || strpos($path, 'public/uploads/') === 0) {
        return $base . '/' . $path;
    }

    return $base . '/public/' . $fallback;
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/View/layout/header.php';
    require __DIR__ . '/View/' . $view . '.php';
    require __DIR__ . '/View/layout/footer.php';
}

function finish_action(string $page, string $message, string $type = 'success', array $params = []): void
{
    set_flash($message, $type);
    redirect_to($page, $params);
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function is_ajax_request(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}
