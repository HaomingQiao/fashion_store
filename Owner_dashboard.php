<?php
require_once 'functions.php';

if (!isLoggedIn() || !isOwner()) {
    header('Location: index.php');
    exit;
}

$summary     = getSalesSummary();
$daily       = getSalesByDay(14);   // last 14 days
$monthly     = getSalesByMonth(12); // last 12 months
$yearly      = getSalesByYear();
$topProducts = getTopProducts(10);
$lowStock    = getLowStockProducts();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Owner Dashboard - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .admin-card {
            background:#fff;
            padding:1.5rem;
            border-radius:10px;
            box-shadow:0 4px 12px rgba(15,23,42,0.1);
            border:1px solid #e5e7eb;
        }
        .admin-card h2 {
            font-size:1rem;
            text-transform:uppercase;
            letter-spacing:0.12em;
            margin-bottom:0.75rem;
        }
        .stat-big {
            font-size:1.6rem;
            font-weight:700;
            margin-bottom:0.3rem;
        }
        .stat-label {
            font-size:0.85rem;
            color:#6b7280;
        }
        table.admin-table {
            width:100%;
            border-collapse:collapse;
            font-size:0.9rem;
        }
        table.admin-table th,
        table.admin-table td {
            padding:0.5rem 0.4rem;
            border-bottom:1px solid #f3f4f6;
            text-align:left;
        }
        table.admin-table th {
            font-size:0.8rem;
            text-transform:uppercase;
            letter-spacing:0.08em;
            color:#6b7280;
        }
    </style>
</head>
<body>
    <?php header_template('owner'); ?>

    <main>
        <h1 style="margin-bottom:1.5rem;">Owner Dashboard</h1>

        <!-- Top summary cards -->
        <div class="admin-grid">
            <div class="admin-card">
                <h2>Total Revenue</h2>
                <div class="stat-big"><?= formatPrice($summary['total_revenue'] ?? 0) ?></div>
                <div class="stat-label">All paid orders</div>
            </div>
            <div class="admin-card">
                <h2>Total Orders</h2>
                <div class="stat-big"><?= (int)($summary['orders_count'] ?? 0) ?></div>
                <div class="stat-label">Completed / paid orders</div>
            </div>
            <div class="admin-card">
                <h2>Units Sold</h2>
                <div class="stat-big"><?= (int)($summary['total_units'] ?? 0) ?></div>
                <div class="stat-label">Items sold across all products</div>
            </div>
        </div>

        <!-- Sales by day -->
        <div class="admin-card">
            <h2>Sales by Day (Last 14 Days)</h2>
            <table class="admin-table">
                <tr>
                    <th>Date</th>
                    <th>Orders</th>
                    <th>Revenue</th>
                </tr>
                <?php foreach ($daily as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['day']) ?></td>
                        <td><?= (int)$row['orders_count'] ?></td>
                        <td><?= formatPrice($row['revenue']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Sales by month -->
        <div class="admin-card" style="margin-top:2rem;">
            <h2>Sales by Month</h2>
            <table class="admin-table">
                <tr>
                    <th>Month</th>
                    <th>Orders</th>
                    <th>Revenue</th>
                </tr>
                <?php foreach ($monthly as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['month']) ?></td>
                        <td><?= (int)$row['orders_count'] ?></td>
                        <td><?= formatPrice($row['revenue']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Sales by year -->
        <div class="admin-card" style="margin-top:2rem;">
            <h2>Sales by Year</h2>
            <table class="admin-table">
                <tr>
                    <th>Year</th>
                    <th>Orders</th>
                    <th>Revenue</th>
                </tr>
                <?php foreach ($yearly as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['year']) ?></td>
                        <td><?= (int)$row['orders_count'] ?></td>
                        <td><?= formatPrice($row['revenue']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Top products -->
        <div class="admin-card" style="margin-top:2rem;">
            <h2>Top Products (Most Popular / Stylish)</h2>
            <table class="admin-table">
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Units Sold</th>
                    <th>Revenue</th>
                </tr>
                <?php foreach ($topProducts as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= htmlspecialchars($p['category']) ?></td>
                        <td><?= (int)$p['units_sold'] ?></td>
                        <td><?= formatPrice($p['revenue']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- Low stock products -->
        <div class="admin-card" style="margin-top:2rem;">
            <h2>Low Stock Products (Inventory Control)</h2>
            <?php if (empty($lowStock)): ?>
                <p>All products have healthy stock levels.</p>
            <?php else: ?>
                <table class="admin-table">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>In Stock</th>
                        <th>Reorder Level</th>
                    </tr>
                    <?php foreach ($lowStock as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= htmlspecialchars($p['category']) ?></td>
                            <td><?= (int)$p['stock_qty'] ?></td>
                            <td><?= (int)$p['reorder_level'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
