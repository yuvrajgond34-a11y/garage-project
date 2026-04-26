<?php
// Reports page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Invoice.php';
require_once 'classes/JobCard.php';
require_once 'classes/Parts.php';

$user = new User();
$invoice = new Invoice();
$jobCard = new JobCard();
$parts = new Parts();

// Get date range
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Get reports data
$salesReport = $invoice->getSalesReport($startDate, $endDate);
$revenueStats = $invoice->getRevenueStats($startDate, $endDate);
$lowStock = $parts->getLowStock();
$inventoryValue = $parts->getTotalInventoryValue();

// Get job card stats
$totalJobs = $jobCard->getDashboardStats();

$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-car"></i>
            <span>Garage Manager</span>
        </div>
        <nav>
            <a href="index.php"><i class="fas fa-home"></i> Dashboard</a>
            <a href="customers.php"><i class="fas fa-users"></i> Customers</a>
            <a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a>
            <a href="jobcards.php"><i class="fas fa-clipboard-list"></i> Job Cards</a>
            <a href="services.php"><i class="fas fa-tools"></i> Services</a>
            <a href="parts.php"><i class="fas fa-cogs"></i> Parts</a>
            <a href="invoices.php"><i class="fas fa-file-invoice"></i> Invoices</a>
            <a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a>
            <?php if ($user->hasRole('admin')): ?>
            <a href="users.php"><i class="fas fa-user-cog"></i> Users</a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>Reports</h1>
            <div class="user-info">
                <span>Welcome, <?php echo $currentUser['full_name']; ?></span>
            </div>
        </header>

        <div class="content">
            <div class="report-filters">
                <form method="GET" class="date-filter">
                    <label>From:</label>
                    <input type="date" name="start_date" value="<?php echo $startDate; ?>">
                    <label>To:</label>
                    <input type="date" name="end_date" value="<?php echo $endDate; ?>">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>₹<?php echo number_format($revenueStats['total_sales'] ?? 0, 0); ?></h3>
                        <p>Total Sales</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>₹<?php echo number_format($revenueStats['collected'] ?? 0, 0); ?></h3>
                        <p>Collected</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3>₹<?php echo number_format(($revenueStats['pending'] ?? 0) + ($revenueStats['partial'] ?? 0), 0); ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <div class="stat-info">
                        <h3>₹<?php echo number_format($inventoryValue, 0); ?></h3>
                        <p>Inventory Value</p>
                    </div>
                </div>
            </div>

            <div class="report-sections">
                <div class="report-section">
                    <h2>Sales Report (<?php echo date('d M Y', strtotime($startDate)); ?> - <?php echo date('d M Y', strtotime($endDate)); ?>)</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Invoice No</th>
                                <th>Job Card</th>
                                <th>Vehicle</th>
                                <th>Customer</th>
                                <th>Amount (₹)</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salesReport as $inv): ?>
                            <tr>
                                <td><?php echo $inv['invoice_number']; ?></td>
                                <td><?php echo $inv['job_card_number']; ?></td>
                                <td><?php echo htmlspecialchars($inv['vehicle_number']); ?></td>
                                <td><?php echo htmlspecialchars($inv['customer_name']); ?></td>
                                <td><?php echo number_format($inv['total_amount'], 2); ?></td>
                                <td><?php echo date('d-m-Y', strtotime($inv['invoice_date'])); ?></td>
                                <td><span class="status-badge <?php echo $inv['payment_status']; ?>"><?php echo ucfirst($inv['payment_status']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($salesReport)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No sales in this period</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="report-section">
                    <h2>Low Stock Items</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Part No</th>
                                <th>Part Name</th>
                                <th>Category</th>
                                <th>Current Stock</th>
                                <th>Min Level</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStock as $p): ?>
                            <tr>
                                <td><?php echo $p['part_number']; ?></td>
                                <td><?php echo $p['part_name']; ?></td>
                                <td><?php echo $p['category']; ?></td>
                                <td class="text-danger"><?php echo $p['quantity_in_stock']; ?></td>
                                <td><?php echo $p['min_stock_level']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($lowStock)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No low stock items</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>