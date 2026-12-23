<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/Model/UserModel.php';
require __DIR__ . '/Model/IssueModel.php';
require __DIR__ . '/Model/VoteModel.php';
require __DIR__ . '/Model/AnnouncementModel.php';
require __DIR__ . '/Controller/AuthController.php';
require __DIR__ . '/Controller/IssueController.php';
require __DIR__ . '/Controller/VoteController.php';
require __DIR__ . '/Controller/AnnouncementController.php';
require __DIR__ . '/Controller/AdminController.php';

ini_set('session.gc_maxlifetime', (string) (7 * 24 * 60 * 60));
$sessionPath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => ($sessionPath === '' ? '/' : $sessionPath . '/'),
    'secure' => secure_cookie_flag(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

set_exception_handler(function (Throwable $error): void {
    error_log($error->__toString());
    if (is_ajax_request()) {
        json_response(['success' => false, 'message' => 'The request could not be completed. Please try again.'], 500);
    }

    http_response_code(500);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>CityFix error</title>';
    echo '<body><main><h1>CityFix could not load this page</h1>';
    echo '<p>Check that MySQL is running and the database settings are correct.</p>';
    echo '<p><a href="' . e(app_url()) . '">Return to CityFix</a></p></main></body></html>';
});

$page = $_GET['page'] ?? 'home';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        switch ($action) {
            case 'signup':
                (new AuthController())->signup();
                break;
            case 'admin_setup':
                (new AuthController())->setupAdmin();
                break;
            case 'login':
                (new AuthController())->login();
                break;
            case 'logout':
                (new AuthController())->logout();
                break;
            case 'profile_update':
                (new AuthController())->updateProfile();
                break;
            case 'password_change':
                (new AuthController())->changePassword();
                break;
            case 'issue_create':
                (new IssueController())->create();
                break;
            case 'issue_update':
                (new IssueController())->updateOwn();
                break;
            case 'issue_staff_update':
                (new IssueController())->updateStaff();
                break;
            case 'issue_delete':
                (new IssueController())->deleteOwn();
                break;
            case 'issue_status':
                (new IssueController())->updateStatus();
                break;
            case 'vote':
                (new VoteController())->toggle();
                break;
            case 'announcement_create':
                (new AnnouncementController())->create();
                break;
            case 'announcement_delete':
                (new AnnouncementController())->delete();
                break;
            case 'announcement_update':
                (new AnnouncementController())->update();
                break;
            case 'user_save':
                (new AdminController())->saveUser();
                break;
            case 'user_toggle':
                (new AdminController())->toggleUser();
                break;
            case 'user_delete':
                (new AdminController())->deleteUser();
                break;
            default:
                http_response_code(400);
                exit('Unknown form action.');
        }
    } catch (InvalidUploadException $error) {
        set_flash($error->getMessage(), 'error');
        if ($action === 'signup') {
            redirect_to('signup');
        }

        $tab = [
            'issue_create' => 'report',
            'issue_update' => 'uploads',
            'issue_staff_update' => 'issues',
            'profile_update' => 'profile',
        ][$action] ?? '';
        redirect_to('dashboard', $tab === '' ? [] : ['tab' => $tab]);
    } catch (Throwable $error) {
        error_log($error->__toString());
        if (is_ajax_request()) {
            json_response(['success' => false, 'message' => 'The request could not be completed. Please try again.'], 500);
        }
        set_flash('Something went wrong while saving your changes. Please try again.', 'error');
        redirect_to(current_user() ? 'dashboard' : 'home');
    }
}

if ($page === 'dashboard') {
    $user = require_login();
    $tab = $_GET['tab'] ?? '';
    $userModel = new UserModel();
    $issueModel = new IssueModel();
    $announcementModel = new AnnouncementModel();
    $data = ['user' => $user, 'title' => 'CityFix dashboard'];

    if ($user['role'] === 'citizen') {
        $preferences = $_SESSION['issue_preferences'] ?? ['search' => '', 'sort' => 'latest'];
        if (isset($_GET['search']) || isset($_GET['sort'])) {
            $preferences = [
                'search' => trim($_GET['search'] ?? ''),
                'sort' => in_array($_GET['sort'] ?? 'latest', ['latest', 'upvotes', 'downvotes'], true)
                    ? ($_GET['sort'] ?? 'latest') : 'latest',
            ];
            $_SESSION['issue_preferences'] = $preferences;
        }
        $data['search'] = $preferences['search'];
        $data['sort'] = $preferences['sort'];
        $data['issues'] = $tab === 'uploads'
            ? $issueModel->mine((int) $user['id'])
            : $issueModel->publicIssues($data['search'], $data['sort'], (int) $user['id']);
        if ($tab === 'profile') {
            $data['profile'] = $userModel->findById((int) $user['id']);
        }
    } elseif ($user['role'] === 'authority') {
        $filters = $_SESSION['manage_filters']['authority'] ?? ['status' => '', 'location' => ''];
        if (isset($_GET['status']) || isset($_GET['location'])) {
            $filters = [
                'status' => in_array($_GET['status'] ?? '', ['pending', 'reviewed', 'resolved', 'rejected'], true)
                    ? ($_GET['status'] ?? '') : '',
                'location' => trim($_GET['location'] ?? ''),
            ];
            $_SESSION['manage_filters']['authority'] = $filters;
        }
        $data['issues'] = $issueModel->manage($filters['status'], $filters['location']);
        $data['statusFilter'] = $filters['status'];
        $data['locationFilter'] = $filters['location'];
        $data['stats'] = [
            'issues' => $issueModel->statistics(),
            'announcements' => $announcementModel->count(),
        ];
        if ($tab === 'profile') {
            $data['profile'] = $userModel->findById((int) $user['id']);
        }
    } else {
        $data['stats'] = [
            'users' => $userModel->statistics(),
            'issues' => $issueModel->statistics(),
            'announcements' => $announcementModel->count(),
        ];
        $filters = $_SESSION['manage_filters']['admin'] ?? ['status' => '', 'location' => ''];
        if (isset($_GET['status']) || isset($_GET['location'])) {
            $filters = [
                'status' => in_array($_GET['status'] ?? '', ['pending', 'reviewed', 'resolved', 'rejected'], true)
                    ? ($_GET['status'] ?? '') : '',
                'location' => trim($_GET['location'] ?? ''),
            ];
            $_SESSION['manage_filters']['admin'] = $filters;
        }
        $data['issues'] = $issueModel->manage($filters['status'], $filters['location']);
        $data['statusFilter'] = $filters['status'];
        $data['locationFilter'] = $filters['location'];
        $userRoleFilter = $_SESSION['user_role_filter'] ?? 'citizen';
        if (isset($_GET['role'])) {
            $userRoleFilter = in_array($_GET['role'], ['citizen', 'authority', 'admin'], true)
                ? $_GET['role'] : 'citizen';
            $_SESSION['user_role_filter'] = $userRoleFilter;
        }
        $data['userRoleFilter'] = $userRoleFilter;
        $data['users'] = $tab === 'users' ? $userModel->listByRole($data['userRoleFilter']) : [];
        if ($tab === 'profile') {
            $data['profile'] = $userModel->findById((int) $user['id']);
        }
    }

    $data['announcements'] = $announcementModel->all();
    render('dashboard', $data);
    exit;
}

if ($page === 'setup-admin') {
    if (current_user()) {
        redirect_to('dashboard');
    }
    if (strlen(admin_setup_token()) < 32 || (new UserModel())->hasAdmin()) {
        http_response_code(404);
        render('not-found', ['title' => 'Page not found — CityFix']);
        exit;
    }

    render('auth/setup-admin', ['title' => 'Create first administrator — CityFix']);
    exit;
}

if ($page === 'login' || $page === 'signup') {
    if (current_user()) {
        redirect_to('dashboard');
    }
    render('auth/' . $page, ['title' => $page === 'login' ? 'Log in — CityFix' : 'Sign up — CityFix']);
    exit;
}

if ($page !== 'home') {
    http_response_code(404);
    render('not-found', ['title' => 'Page not found — CityFix']);
    exit;
}

try {
    $homeIssues = (new IssueModel())->publicIssues('', 'latest');
    render('home', ['issues' => array_slice($homeIssues, 0, 6), 'title' => 'CityFix — Report local issues']);
} catch (Throwable $error) {
    error_log($error->__toString());
    http_response_code(503);
    render('home', [
        'issues' => [],
        'title' => 'CityFix — Report local issues',
        'databaseMessage' => 'CityFix could not read its MySQL database. Check the database settings and schema, then follow README.md.',
    ]);
}
