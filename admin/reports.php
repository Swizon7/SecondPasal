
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

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Status filter
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$allowedStatuses = ['pending', 'resolved'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$where = '';

if ($status !== '') {
    $where = "WHERE reports.status = ?";
}

/* ==========================
   PAGINATION SETTINGS
========================== */

$limit = 10;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if ($page === false || $page === null || $page < 1) {
    $page = 1;
}

/* ==========================
   COUNT TOTAL REPORTS
========================== */

$countSql = "
    SELECT COUNT(*) AS total
    FROM reports

    INNER JOIN users
        ON users.id = reports.reporter_id

    INNER JOIN products
        ON products.id = reports.product_id

    INNER JOIN users AS seller
        ON seller.id = products.user_id

    $where
";

$countStmt = mysqli_prepare($conn, $countSql);

if (!$countStmt) {
    die("Unable to count reports.");
}

if ($status !== '') {
    mysqli_stmt_bind_param($countStmt, "s", $status);
}

mysqli_stmt_execute($countStmt);

$countResult = mysqli_stmt_get_result($countStmt);

$totalReports = (int) mysqli_fetch_assoc($countResult)['total'];

/* Calculate total pages */

$totalPages = max(1, (int) ceil($totalReports / $limit));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

/* ==========================
   FETCH CURRENT PAGE REPORTS
========================== */

$sql = "
    SELECT
        reports.id,
        reports.reason,
        reports.description,
        reports.status,
        reports.admin_remarks,
        reports.created_at,
        users.name AS reporter_name,
        products.id AS product_id,
        products.title AS product_title,
        seller.name AS seller_name

    FROM reports

    INNER JOIN users
        ON users.id = reports.reporter_id

    INNER JOIN products
        ON products.id = reports.product_id

    INNER JOIN users AS seller
        ON seller.id = products.user_id

    $where

    ORDER BY reports.id DESC

    LIMIT ? OFFSET ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to load reports.");
}

if ($status !== '') {
    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $status,
        $limit,
        $offset
    );
} else {
    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $limit,
        $offset
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Reports | SecondPasal</title>

<link rel="stylesheet" href="../assets/css/admin_sidebar.css">
<link rel="stylesheet" href="../assets/css/admin_reports.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

</head>

<body>

<div class="admin-layout">

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="admin-brand">
        <i class="fa-solid fa-user-shield"></i>
        <span>SecondPasal</span>
    </div>

    <p class="admin-label">ADMIN PANEL</p>

    <nav>

        <a href="dashboard.php">
            <i class="fa-solid fa-chart-line"></i>
            Dashboard
        </a>

        <a href="users.php">
            <i class="fa-solid fa-users"></i>
            Users
        </a>

        <a href="products.php">
            <i class="fa-solid fa-box"></i>
            Products
        </a>

        <a href="categories.php">
            <i class="fa-solid fa-list"></i>
            Categories
        </a>

        <a href="reports.php" class="active">
            <i class="fa-solid fa-flag"></i>
            Reports
        </a>

        <a href="../homepage/homepage.php">
            <i class="fa-solid fa-globe"></i>
            Visit Website
        </a>

        <a href="logout.php" class="logout-link">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>

    </nav>

</aside>


<!-- MAIN CONTENT -->

<main class="admin-main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>

            <h1>Reports</h1>

            <p>Review product reports submitted by users.</p>

        </div>

        <div class="admin-account">

            <i class="fa-solid fa-circle-user"></i>

            <?php echo htmlspecialchars($_SESSION['name']); ?>

        </div>

    </div>


    <!-- SUCCESS AND ERROR MESSAGES -->

    <?php if (
        isset($_GET['success']) &&
        $_GET['success'] === 'resolved'
    ) { ?>

        <div class="admin-success">

            <i class="fa-solid fa-circle-check"></i>

            Report resolved successfully. Remarks saved.

            <?php if (($_GET['email'] ?? '') === 'sent') { ?>

                Reporter notification email sent.

            <?php } else { ?>

                Email could not be sent. Please check mail configuration.

            <?php } ?>

        </div>

    <?php } elseif (isset($_GET['error'])) { ?>

        <div class="admin-error">

            <?php

            $errors = [
                'invalid' => 'Please enter valid resolution remarks.',
                'notfound' => 'Report not found or already resolved.',
                'failed' => 'Unable to update the report.',
                'csrf' => 'Session expired. Refresh the page and try again.'
            ];

            echo htmlspecialchars(
                $errors[$_GET['error']] ?? 'Something went wrong.'
            );

            ?>

        </div>

    <?php } ?>


    <!-- STATUS FILTER -->

    <div class="report-filters">

        <a
            href="reports.php"
            class="<?php echo $status === '' ? 'active' : ''; ?>">

            All

        </a>

        <a
            href="reports.php?status=pending"
            class="<?php echo $status === 'pending' ? 'active' : ''; ?>">

            Pending

        </a>

        <a
            href="reports.php?status=resolved"
            class="<?php echo $status === 'resolved' ? 'active' : ''; ?>">

            Resolved

        </a>

    </div>


    <!-- REPORTS TABLE -->

    <div class="reports-card">

        <div class="table-container">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Product</th>
                        <th>Reporter</th>
                        <th>Reason</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Admin Remarks</th>
                        <th>Date</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php while ($report = mysqli_fetch_assoc($result)) { ?>

                        <tr>

                            <td>
                                #<?php echo (int)$report['id']; ?>
                            </td>

                            <td>

                                <a
                                    href="../products/product_details.php?id=<?php echo (int)$report['product_id']; ?>"
                                    target="_blank">

                                    <?php echo htmlspecialchars($report['product_title']); ?>

                                </a>

                            </td>

                            <td>
                                <?php echo htmlspecialchars($report['reporter_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($report['reason']); ?>
                            </td>

                           <td class="description-cell">
    <div
        class="description-text"
        title="<?php echo htmlspecialchars($report['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
    >
        <?php echo htmlspecialchars($report['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
    </div>
</td>

                            <td>

                                <span class="report-status <?php echo strtolower($report['status']); ?>">

                                    <?php echo htmlspecialchars(ucfirst($report['status'])); ?>

                                </span>

                            </td>

                            <!-- ADMIN REMARKS -->

                            <td class="remarks-cell">

                                <?php if (!empty($report['admin_remarks'])) { ?>

                                    <?php echo nl2br(htmlspecialchars($report['admin_remarks'])); ?>

                                <?php } else { ?>

                                    <span class="muted-text">
                                        Not resolved yet
                                    </span>

                                <?php } ?>

                            </td>

                            <td>

                                <?php
                                echo date(
                                    "Y-m-d",
                                    strtotime($report['created_at'])
                                );
                                ?>

                            </td>

                            <!-- ACTION -->

                            <td>

                                <?php if ($report['status'] === 'pending') { ?>

                                    <button
                                        type="button"
                                        class="resolve-btn open-resolve-dialog"

                                        data-report-id="<?php echo (int)$report['id']; ?>"

                                        data-product="<?php echo htmlspecialchars(
                                            $report['product_title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>"

                                        data-reason="<?php echo htmlspecialchars(
                                            $report['reason'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>">

                                        Resolve

                                    </button>

                                <?php } else { ?>

                                    <span class="resolved-text">
                                        Resolved
                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="9" class="no-data">
                            No reports found.
                        </td>

                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>
<!-- PAGINATION -->

<div class="pagination-wrapper">

    <div class="pagination-info">

        Showing
        <?php echo $totalReports > 0 ? $offset + 1 : 0; ?>

        to

        <?php echo min($offset + $limit, $totalReports); ?>

        of <?php echo $totalReports; ?> reports

    </div>

    <?php if ($totalPages > 1) { ?>

        <div class="pagination">

            <!-- Previous -->

            <?php if ($page > 1) { ?>

                <a href="reports.php?<?php echo http_build_query([
                    'status' => $status,
                    'page' => $page - 1
                ]); ?>">

                    <i class="fa-solid fa-chevron-left"></i>
                    Previous

                </a>

            <?php } ?>

            <!-- Page Numbers -->

            <?php for ($i = 1; $i <= $totalPages; $i++) { ?>

                <a
                    href="reports.php?<?php echo http_build_query([
                        'status' => $status,
                        'page' => $i
                    ]); ?>"
                    class="<?php echo ($page == $i) ? 'active' : ''; ?>"
                >

                    <?php echo $i; ?>

                </a>

            <?php } ?>

            <!-- Next -->

            <?php if ($page < $totalPages) { ?>

                <a href="reports.php?<?php echo http_build_query([
                    'status' => $status,
                    'page' => $page + 1
                ]); ?>">

                    Next
                    <i class="fa-solid fa-chevron-right"></i>

                </a>

            <?php } ?>

        </div>

    <?php } ?>

</div>
</main>

</div>


<!-- CUSTOM RESOLVE DIALOG -->

<div class="dialog-overlay" id="resolveDialog">

    <div class="resolve-dialog">

        <button
            type="button"
            class="dialog-close"
            id="closeResolveDialog">

            <i class="fa-solid fa-xmark"></i>

        </button>

        <div class="dialog-icon">
            <i class="fa-solid fa-clipboard-check"></i>
        </div>

        <h2>Resolve Report</h2>

        <p class="dialog-subtitle">
            Add remarks explaining how this report was handled.
        </p>


        <div class="dialog-report-info">

            <p>
                <strong>Product:</strong>
                <span id="dialogProduct"></span>
            </p>

            <p>
                <strong>Reason:</strong>
                <span id="dialogReason"></span>
            </p>

        </div>


        <form
            action="report_action.php"
            method="POST"
            id="resolveReportForm">

            <input
                type="hidden"
                name="report_id"
                id="dialogReportId">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">


            <label>Resolution Remarks</label>

            <textarea
                name="admin_remarks"
                id="adminRemarks"
                rows="4"
                maxlength="1000"
                placeholder="Enter your resolution remarks..."
                required></textarea>


            <div class="dialog-hint">
                These remarks will also be sent to the reporter by email.
            </div>


            <div class="dialog-actions">

                <button
                    type="button"
                    class="dialog-cancel"
                    id="cancelResolveDialog">

                    Cancel

                </button>

                <button
                    type="submit"
                    class="dialog-submit">

                    <i class="fa-solid fa-check"></i>
                    Resolve Report

                </button>

            </div>

        </form>

    </div>

</div>


<!-- JAVASCRIPT -->

<script>

const resolveDialog = document.getElementById('resolveDialog');

const resolveForm = document.getElementById('resolveReportForm');


// Open dialog
document.querySelectorAll('.open-resolve-dialog').forEach(button => {

    button.addEventListener('click', function() {

        document.getElementById('dialogReportId').value =
            this.dataset.reportId;

        document.getElementById('dialogProduct').textContent =
            this.dataset.product;

        document.getElementById('dialogReason').textContent =
            this.dataset.reason;

        resolveDialog.classList.add('show');

        document.getElementById('adminRemarks').focus();

    });

});


// Close dialog
function closeResolveDialog() {

    resolveDialog.classList.remove('show');

    resolveForm.reset();

}


// Close button
document.getElementById('closeResolveDialog')
.addEventListener('click', closeResolveDialog);


// Cancel button
document.getElementById('cancelResolveDialog')
.addEventListener('click', closeResolveDialog);


// Click outside dialog
resolveDialog.addEventListener('click', function(event) {

    if (event.target === resolveDialog) {
        closeResolveDialog();
    }

});


// Escape key
document.addEventListener('keydown', function(event) {

    if (
        event.key === 'Escape' &&
        resolveDialog.classList.contains('show')
    ) {
        closeResolveDialog();
    }

});

</script>

</body>
</html>
