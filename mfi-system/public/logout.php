<?php
require_once __DIR__ . '/../web_app/config/config.php';

if (isLoggedIn()) {
    session_destroy();
}
redirect('index.php');
