<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['apply_guest_key']) || !is_string($_SESSION['apply_guest_key'])) {
    $_SESSION['apply_guest_key'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['apply_csrf']) || !is_string($_SESSION['apply_csrf'])) {
    $_SESSION['apply_csrf'] = bin2hex(random_bytes(32));
}
