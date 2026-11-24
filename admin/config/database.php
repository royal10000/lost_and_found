<?php
require_once __DIR__ . '/../../configs/Database.php';
require_once __DIR__ . '/../../includes/session.php';
if (!Session::isLoggedIn()) {
    header('Location: ../public/login.php');
    exit;
}
if (!Session::isAdmin()) {
    http_response_code(403);
    exit('Administrator access required.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Session::validCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Your session expired. Refresh the page and try again.');
}
class AdminDatabase extends Database {}
