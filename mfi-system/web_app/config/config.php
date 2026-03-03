<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
date_default_timezone_set('Asia/Manila');

define('APP_NAME', 'LenDen');
define('APP_URL', 'http://localhost/mfi-system');
define('DEFAULT_PAGE_SIZE', 10);
define('DATE_FORMAT', 'Y-m-d');
define('DISPLAY_DATE_FORMAT', 'd M Y');

define('LOAN_STATUS_DRAFT', 'draft');
define('LOAN_STATUS_UNDER_REVIEW', 'under_review');
define('LOAN_STATUS_PENDING', 'pending');
define('LOAN_STATUS_APPROVED', 'approved');
define('LOAN_STATUS_REJECTED', 'rejected');
define('LOAN_STATUS_DISBURSED', 'disbursed');
define('LOAN_STATUS_COMPLETED', 'completed');
define('LOAN_STATUS_DEFAULTED', 'defaulted');

define('DEFAULT_INTEREST_RATE', 10);
define('MIN_LOAN_AMOUNT', 1000);
define('MAX_LOAN_AMOUNT', 1000000);
define('MAX_ACTIVE_DISBURSED_LOANS_PER_CLIENT', 2);
/** Max total monthly loan payments as fraction of client monthly income (e.g. 0.4 = 40%). */
define('MAX_PAYMENT_TO_INCOME_RATIO', 0.4);
/** Max loan principal as multiple of monthly income (e.g. 12 = up to 12 months income). */
define('MAX_LOAN_TO_INCOME_MONTHS', 12);

require_once __DIR__ . '/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/** Manager / Loan Approver: can approve loans, view all data and reports; cannot manage users or settings */
function isManager() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'manager';
}

/** Loan Officer / Data Entry: can only see and manage their own clients; cannot approve loans or view reports */
function isLoanOfficer() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'loan_officer' || $_SESSION['role'] === 'clerk');
}

function canManageUsers() {
    return isAdmin();
}

function canApproveLoans() {
    return isAdmin() || isManager();
}

function canAccessReports() {
    return isAdmin() || isManager();
}

function canManageGroups() {
    return isAdmin() || isManager();
}

function canSeeAllClients() {
    return isAdmin() || isManager();
}

/** For loan officers: restrict data to clients (and their loans/payments) created by this user */
function getCreatedByFilter() {
    if (isLoanOfficer() && !empty($_SESSION['user_id'])) {
        return (int) $_SESSION['user_id'];
    }
    return null;
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getUserName() {
    return $_SESSION['username'] ?? 'Guest';
}

function redirect($page) {
    header("Location: " . APP_URL . "/public/" . $page);
    exit;
}

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatCurrency($amount) {
    return 'PHP ' . number_format($amount, 2);
}

function formatDate($date) {
    if (empty($date)) return '-';
    return date(DISPLAY_DATE_FORMAT, strtotime($date));
}

function logActivity($action, $details = '') {
    $logDir = __DIR__ . '/../../logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    $logFile = $logDir . '/audit.log';
    $entry = date('Y-m-d H:i:s') . " | User: " . getUserName() . " | Action: $action | Details: $details\n";
    @file_put_contents($logFile, $entry, FILE_APPEND);
}

/** Audit trail (DB): immutable log for compliance. Call with $db from Database::getConnection(). */
function auditLog($db, $action, $entityType = null, $entityId = null, $details = '') {
    try {
        $stmt = $db->prepare("INSERT INTO audit_log (user_id, username, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :uname, :action, :etype, :eid, :details, :ip)");
        $stmt->execute([
            ':uid' => getUserId(),
            ':uname' => getUserName(),
            ':action' => $action,
            ':etype' => $entityType,
            ':eid' => $entityId,
            ':details' => $details,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (Throwable $e) {
        // audit_log table may not exist yet
    }
}
