<?php
require('database.php');
session_start();
$month = $_GET['month'] ?? '';
$days = null;
$month_label = '';
$month_summary = ['total_orders' => 0, 'total_items' => 0, 'total_sales' => 0];
if (preg_match('/^\d{4}-\d{2}$/', $month)) {
    $start = DateTime::createFromFormat('!Y-m-d', $month . '-01');
    if ($start && $start->format('Y-m') === $month) {
        $month_label = $start->format('F Y');
        $end = (clone $start)->modify('first day of next month');
        $stmt = mysqli_prepare($connection, "
            SELECT DATE(o.Order_Date) AS day_key,
                   COUNT(DISTINCT o.Order_ID) AS total_orders,
                   COALESCE(SUM(items.total_items), 0) AS total_items,
                   COALESCE(SUM(pay.total_sales), 0) AS total_sales
            FROM order_r o
            LEFT JOIN (SELECT Order_ID, SUM(Quantity) AS total_items FROM order_detail GROUP BY Order_ID) items ON items.Order_ID = o.Order_ID
            LEFT JOIN (SELECT Order_ID, SUM(Payment_total) AS total_sales FROM payment GROUP BY Order_ID) pay ON pay.Order_ID = o.Order_ID
            WHERE o.Order_Date >= ? AND o.Order_Date < ?
            GROUP BY DATE(o.Order_Date)
        ");
        $start_str = $start->format('Y-m-d');
        $end_str = $end->format('Y-m-d');
        mysqli_stmt_bind_param($stmt, 'ss', $start_str, $end_str);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $by_day = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $by_day[$row['day_key']] = $row;
            $month_summary['total_orders'] += (int)$row['total_orders'];
            $month_summary['total_items'] += (int)$row['total_items'];
            $month_summary['total_sales'] += (float)$row['total_sales'];
        }
        $days = [];
        for ($day = clone $start; $day < $end; $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $days[] = [
                'date' => $key,
                'label' => $day->format('M j, Y'),
                'total_orders' => (int)($by_day[$key]['total_orders'] ?? 0),
                'total_items' => (int)($by_day[$key]['total_items'] ?? 0),
                'total_sales' => (float)($by_day[$key]['total_sales'] ?? 0),
            ];
        }
    }
}
include('Navigation.php');
include('Navigation_report.php');
?>
<div class="page-heading">
    <div>
        <p class="eyebrow">Performance</p>
        <h1><?= $days !== null ? htmlspecialchars($month_label) . ' daily breakdown' : 'Monthly report detail' ?></h1>
        <p class="page-subtitle">Day-by-day orders, items sold, and sales for the selected month.</p>
    </div>
    <a class="button" href="Reports.php?period=monthly">← Back to monthly report</a>
</div>
<form method="GET" class="filters"><label for="report-month">Report month</label><input id="report-month" type="month" name="month" value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>"><button class="primary" type="submit">View report</button></form>
<?php if ($days !== null): ?>
<div class="report-summary"><div class="summary-chip">Orders<strong><?= (int)$month_summary['total_orders'] ?></strong></div><div class="summary-chip">Items sold<strong><?= (int)$month_summary['total_items'] ?></strong></div><div class="summary-chip">Total sales<strong><?= number_format((float)$month_summary['total_sales'], 2) ?></strong></div></div>
<div class="section-heading"><h2>Daily results for <?= htmlspecialchars($month_label) ?></h2></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Orders</th><th>Items sold</th><th>Total sales</th><th>Details</th></tr></thead><tbody>
<?php if ((int)$month_summary['total_orders'] === 0): ?>
<tr><td colspan="5" class="empty-state">No orders were recorded in this month.</td></tr>
<?php else: foreach ($days as $day): ?>
<tr>
    <td><strong><?= htmlspecialchars($day['label']) ?></strong></td>
    <td><?= $day['total_orders'] ?></td>
    <td><?= $day['total_items'] ?></td>
    <td><?= number_format($day['total_sales'], 2) ?></td>
    <td><?php if ($day['total_orders'] > 0): ?><a href="Report_By_Date.php?date=<?= urlencode($day['date']) ?>">View orders</a><?php else: ?><span class="muted">—</span><?php endif; ?></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table></div>
<?php endif; ?>
</main></body></html>
