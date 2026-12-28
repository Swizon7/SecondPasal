<?php

session_start();
include("../db.php");

// Check admin login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: reports.php");
    exit();
}

// CSRF protection
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    header("Location: reports.php?error=csrf");
    exit();
}
// Get submitted values
$reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);

$remarks = $_POST['admin_remarks'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? '';

if (!is_string($remarks) || !is_string($csrfToken)) {
    header("Location: reports.php?error=invalid");
    exit();
}

$remarks = trim($remarks);

if (
    !$reportId ||
    $remarks === '' ||
    mb_strlen($remarks, 'UTF-8') > 1000
) {
    header("Location: reports.php?error=invalid");
    exit();
}

// Get reporter and product information
$detailsStmt = mysqli_prepare(
    $conn,
    "SELECT
        reports.id,
        reports.status,
        reports.reason,
        users.name AS reporter_name,
        users.email AS reporter_email,
        products.title AS product_title
    FROM reports

    INNER JOIN users
        ON users.id = reports.reporter_id

    INNER JOIN products
        ON products.id = reports.product_id

    WHERE reports.id = ?
    LIMIT 1"
);

if (!$detailsStmt) {
    header("Location: reports.php?error=failed");
    exit();
}

mysqli_stmt_bind_param($detailsStmt, "i", $reportId);

mysqli_stmt_execute($detailsStmt);

$result = mysqli_stmt_get_result($detailsStmt);

$report = mysqli_fetch_assoc($result);

// Check report
if (!$report || $report['status'] !== 'pending') {
    header("Location: reports.php?error=notfound");
    exit();
}

// Update report status and remarks
$updateStmt = mysqli_prepare(
    $conn,
    "UPDATE reports
     SET
        status = 'resolved',
        admin_remarks = ?,
        resolved_at = NOW()
     WHERE id = ?
     AND status = 'pending'"
);

if (!$updateStmt) {
    header("Location: reports.php?error=failed");
    exit();
}

mysqli_stmt_bind_param(
    $updateStmt,
    "si",
    $remarks,
    $reportId
);

if (
    !mysqli_stmt_execute($updateStmt) ||
    mysqli_stmt_affected_rows($updateStmt) !== 1
) {
    header("Location: reports.php?error=failed");
    exit();
}

// Send email to the person who reported the product
require_once __DIR__ . '/../includes/send_mail.php';

$emailSent = sendReportResolvedEmail(
    $report['reporter_email'],
    $report['reporter_name'],
    $report['product_title'],
    $report['reason'],
    $remarks
);

// Redirect back to reports page
header(
    "Location: reports.php?success=resolved&email=" .
    ($emailSent ? 'sent' : 'failed')
);

exit();

?>