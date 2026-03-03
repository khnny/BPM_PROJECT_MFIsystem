<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Manila');

define('APP_NAME', 'LenDen');
define('APP_URL', 'http://localhost/mfi-system');
define('CUSTOMER_URL', APP_URL . '/customer');
define('DEFAULT_INTEREST_RATE', 10);
define('MIN_LOAN_AMOUNT', 1000);
define('MAX_LOAN_AMOUNT', 1000000);
define('MAX_ACTIVE_DISBURSED_LOANS_PER_CLIENT', 2);
define('MAX_PAYMENT_TO_INCOME_RATIO', 0.4);
define('MAX_LOAN_TO_INCOME_MONTHS', 12);
define('DATE_FORMAT', 'Y-m-d');
define('DISPLAY_DATE_FORMAT', 'd M Y');

require_once __DIR__ . '/../web_app/config/database.php';

function isClientLoggedIn() {
    return isset($_SESSION['client_id']) && !empty($_SESSION['client_id']);
}

function getClientId() {
    return $_SESSION['client_id'] ?? null;
}

function getClientName() {
    return trim(($_SESSION['client_first_name'] ?? '') . ' ' . ($_SESSION['client_last_name'] ?? ''));
}

function getClientCode() {
    return $_SESSION['client_code'] ?? '';
}

function mustActivateAccount() {
    return !empty($_SESSION['must_activate']);
}

function redirectCustomer($page) {
    header("Location: " . CUSTOMER_URL . "/" . $page);
    exit;
}

function formatCurrency($amount) {
    return 'PHP ' . number_format((float)$amount, 2);
}

function formatDate($date) {
    if (empty($date)) return '-';
    return date(DISPLAY_DATE_FORMAT, strtotime($date));
}

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
