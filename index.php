<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$route = $_GET['page'] ?? 'home';

switch ($route) {
    case 'home':
        require __DIR__ . '/main_home.php';
        break;
    default:
        http_response_code(404);
        require __DIR__ . '/main_home.php';
        break;
}
