<?php
require_once __DIR__ . '/config/config.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/pages/dashboard/index.php');
} else {
    redirect(BASE_URL . '/pages/auth/login.php');
}
