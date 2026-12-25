<nav class="report-nav" aria-label="Report pages">
    <a class="<?= in_array(basename($_SERVER['PHP_SELF']), ['Reports.php', 'Report_By_Month.php'], true) ? 'active' : '' ?>" href="Reports.php">Daily summary</a>
    <a class="<?= basename($_SERVER['PHP_SELF']) === 'Today_Reports.php' ? 'active' : '' ?>" href="Today_Reports.php">Today’s orders</a>
</nav>
