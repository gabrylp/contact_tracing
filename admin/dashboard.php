<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';

$totalVisitors = $pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
$totalLogs = $pdo->query("SELECT COUNT(*) FROM visit_logs")->fetchColumn();
$activeVisits = $pdo->query("SELECT COUNT(*) FROM visit_logs WHERE time_out IS NULL")->fetchColumn();

$today = new DateTime('now', new DateTimeZone('Asia/Manila'));
$todayDate = $today->format('Y-m-d');

$todayEntriesStmt = $pdo->prepare("SELECT COUNT(*) FROM visit_logs WHERE log_date = ?");
$todayEntriesStmt->execute([$todayDate]);
$todayEntries = $todayEntriesStmt->fetchColumn();

$message = '';
$error = '';
$results = [];

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all';
$allowedFilters = ['all', 'inside', 'today'];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

try {
    $visitorColumns = $pdo->query("SHOW COLUMNS FROM visitors")->fetchAll(PDO::FETCH_COLUMN);
    $visitorPkColumn = in_array('id', $visitorColumns, true) ? 'id' : (in_array('visitor_id', $visitorColumns, true) ? 'visitor_id' : null);
} catch (Exception $ex) {
    $error = 'Unable to inspect database structure.';
    $visitorPkColumn = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    $selectedIds = $_POST['selected_ids'] ?? [];

    if (!$visitorPkColumn) {
        $error = 'Visitor primary key column was not detected.';
    } elseif (empty($selectedIds) || !is_array($selectedIds)) {
        $error = 'Please select at least one visitor to delete.';
    } else {
        $cleanIds = array_values(array_filter(array_map('intval', $selectedIds), function ($id) {
            return $id > 0;
        }));

        if (empty($cleanIds)) {
            $error = 'Invalid selection.';
        } else {
            try {
                $pdo->beginTransaction();

                $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));

                $deleteLogs = $pdo->prepare("DELETE FROM visit_logs WHERE visitor_id IN ($placeholders)");
                $deleteLogs->execute($cleanIds);

                $deleteVisitors = $pdo->prepare("DELETE FROM visitors WHERE {$visitorPkColumn} IN ($placeholders)");
                $deleteVisitors->execute($cleanIds);

                $pdo->commit();
                $message = count($cleanIds) . ' visitor record(s) deleted successfully.';
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Bulk delete failed. Please try again.';
            }
        }
    }
}

if ($visitorPkColumn) {
    $whereClauses = [];
    $params = [];

    if ($search !== '') {
        $like = '%' . $search . '%';
        $whereClauses[] = "(
            v.id_number LIKE ?
            OR v.first_name LIKE ?
            OR v.middle_name LIKE ?
            OR v.last_name LIKE ?
            OR v.barangay LIKE ?
            OR v.city LIKE ?
            OR v.province LIKE ?
            OR l.log_date LIKE ?
            OR l.time_in LIKE ?
            OR l.time_out LIKE ?
            OR TIME_FORMAT(l.time_in, '%h:%i %p') LIKE ?
            OR TIME_FORMAT(l.time_out, '%h:%i %p') LIKE ?
            OR TIME_FORMAT(l.time_in, '%l:%i %p') LIKE ?
            OR TIME_FORMAT(l.time_out, '%l:%i %p') LIKE ?
        )";
        $params = array_merge($params, [
            $like, $like, $like, $like, $like, $like, $like, $like,
            $like, $like, $like, $like, $like, $like
        ]);
    }

    if ($filter === 'inside') {
        $whereClauses[] = "l.time_out IS NULL";
    } elseif ($filter === 'today') {
        $whereClauses[] = "l.log_date = ?";
        $params[] = $todayDate;
    }

    $selectVisitorPk = "v.{$visitorPkColumn} AS row_pk";

    $sql = "
        SELECT {$selectVisitorPk}, v.*, l.time_in, l.time_out, l.log_date
        FROM visitors v
        LEFT JOIN visit_logs l ON v.{$visitorPkColumn} = l.visitor_id
    ";

    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $sql .= " ORDER BY l.log_date DESC, l.time_in DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

include '../includes/header.php';
?>

<section class="hero-panel mb-3">
    <span class="eyebrow">Admin Panel</span>
    <h2 class="page-title">Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?></h2>
    <p class="lead">Overview of visitors and office entry/exit logs.</p>
</section>

<section class="kpi-grid mb-3">
    <article class="kpi-card">
        <small>Total Visitors</small>
        <strong><?= number_format($totalVisitors) ?></strong>
    </article>
    <article class="kpi-card">
        <small>Total Logs</small>
        <strong><?= number_format($totalLogs) ?></strong>
    </article>
    <article class="kpi-card">
        <small>Currently Inside</small>
        <strong><?= number_format($activeVisits) ?></strong>
    </article>
    <article class="kpi-card">
        <small>Today</small>
        <strong><?= number_format($todayEntries) ?></strong>
    </article>
</section>

<section class="table-card">
    <div class="panel-titlebar win-mini-title">
        <span>Recent Visit Logs</span>
        <div class="window-controls"><span></span></div>
    </div>

    <?php if ($message): ?>
        <div class="notice notice-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice notice-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="get" class="dashboard-search-form mb-3">
        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
        <div class="form-group" style="margin-bottom:0;">
            <input
                type="text"
                name="search"
                value="<?= htmlspecialchars($search) ?>"
                placeholder="Try: Reyes, 23123900, Lahug, 2026-05-31, or 08:30 AM"
            >
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <form method="post" id="bulkDeleteForm">
        <div class="dashboard-filter-row">
            <div class="dashboard-filter-tabs">
                <a href="dashboard.php?filter=all&search=<?= urlencode($search) ?>" class="btn <?= $filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="dashboard.php?filter=inside&search=<?= urlencode($search) ?>" class="btn <?= $filter === 'inside' ? 'active' : '' ?>">Currently Inside</a>
                <a href="dashboard.php?filter=today&search=<?= urlencode($search) ?>" class="btn <?= $filter === 'today' ? 'active' : '' ?>">Today</a>
            </div>

            <button type="submit" name="bulk_delete" class="btn bulk-delete-btn">Delete Selected</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="selectAllRows">
                        </th>
                        <th>ID Number</th>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($results): ?>
                        <?php foreach ($results as $row): ?>
                            <?php
                                $fullName = trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? '') . ' ' . ($row['middle_name'] ?? ''));
                                $location = trim(($row['barangay'] ?? '') . ', ' . ($row['city'] ?? '') . ', ' . ($row['province'] ?? ''));
                                $isInside = empty($row['time_out']);
                            ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_ids[]" value="<?= (int) $row['row_pk'] ?>" class="row-selector">
                                </td>
                                <td><?= htmlspecialchars($row['id_number'] ?: 'N/A') ?></td>
                                <td><?= htmlspecialchars($fullName) ?></td>
                                <td><?= htmlspecialchars($location) ?></td>
                                <td><?= !empty($row['time_in']) ? htmlspecialchars(date('h:i A', strtotime($row['time_in']))) : '—' ?></td>
                                <td><?= !empty($row['time_out']) ? htmlspecialchars(date('h:i A', strtotime($row['time_out']))) : '—' ?></td>
                                <td><?= !empty($row['log_date']) ? htmlspecialchars(date('M d, Y', strtotime($row['log_date']))) : '—' ?></td>
                                <td>
                                    <span class="badge <?= $isInside ? 'badge-success' : '' ?>">
                                        <?= $isInside ? 'Inside' : 'Signed Out' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit_visitor.php?id=<?= (int) $row['row_pk'] ?>" class="btn btn-secondary">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center">No visit logs found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('selectAllRows');
    const rowSelectors = document.querySelectorAll('.row-selector');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowSelectors.forEach(function (checkbox) {
                checkbox.checked = selectAll.checked;
            });
        });
    }

    if (bulkDeleteForm) {
        bulkDeleteForm.addEventListener('submit', function (e) {
            const selected = document.querySelectorAll('.row-selector:checked');
            if (!selected.length) {
                e.preventDefault();
                alert('Please select at least one visitor to delete.');
                return;
            }

            if (!confirm('Delete selected visitor records?')) {
                e.preventDefault();
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>