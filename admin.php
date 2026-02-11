<?php
require_once 'functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getUser();

// Only owner (user_id = 1) can see dashboard
if (!$user || (int)$user['user_id'] !== 1) {
    header('Location: index.php');
    exit;
}

$overview       = getRevenueOverview();
$topCustomers   = getTopCustomers(5);
$dailyRevenue   = getDailyRevenue(7);
$monthlyRevenue = getMonthlyRevenue(6);
$yearlyRevenue  = getYearlyRevenue(5);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Store Dashboard - <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('admin'); ?>
    
    <main>
        <h1>Store Dashboard</h1>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h2>Revenue Overview</h2>
                <p>Today</p>
                <p><strong><?= formatPrice($overview['today'] ?? 0) ?></strong></p>

                <p style="margin-top:0.75rem;">This Month</p>
                <p><strong><?= formatPrice($overview['this_month'] ?? 0) ?></strong></p>

                <p style="margin-top:0.75rem;">This Year</p>
                <p><strong><?= formatPrice($overview['this_year'] ?? 0) ?></strong></p>

                <hr style="margin:1rem 0; border:none; border-top:1px solid #e5e7eb;">

                <p>Total Revenue</p>
                <p><strong><?= formatPrice($overview['total'] ?? 0) ?></strong></p>
            </div>

            <div class="dashboard-card">
                <h2>Favourite Customers</h2>
                <?php if (empty($topCustomers)): ?>
                    <p>No orders yet.</p>
                <?php else: ?>
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topCustomers as $c): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name'], ENT_QUOTES, 'UTF-8') ?><br>
                                        <small><?= htmlspecialchars($c['email'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td><?= (int)$c['orders_count'] ?></td>
                                    <td><?= formatPrice($c['total_spent'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <h2>Daily Revenue (Last 7 Days)</h2>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dailyRevenue)): ?>
                    <tr><td colspan="2">No data yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($dailyRevenue as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['day'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= formatPrice($row['revenue'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2>Monthly Revenue (Last 6 Months)</h2>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($monthlyRevenue)): ?>
                    <tr><td colspan="2">No data yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($monthlyRevenue as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= formatPrice($row['revenue'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2>Yearly Revenue</h2>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($yearlyRevenue)): ?>
                    <tr><td colspan="2">No data yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($yearlyRevenue as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['year'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= formatPrice($row['revenue'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </main>

    <?php footer_template(); ?>
</body>
</html>
