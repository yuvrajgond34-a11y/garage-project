<?php
// Main index file - Entry point
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';

$user = new User();
$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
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
            <a href="index.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="customers.php"><i class="fas fa-users"></i> Customers</a>
            <a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a>
            <a href="jobcards.php"><i class="fas fa-clipboard-list"></i> Job Cards</a>
            <a href="services.php"><i class="fas fa-tools"></i> Services</a>
            <a href="parts.php"><i class="fas fa-cogs"></i> Parts</a>
            <a href="invoices.php"><i class="fas fa-file-invoice"></i> Invoices</a>
            <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
            <?php if ($user->hasRole('admin')): ?>
            <a href="users.php"><i class="fas fa-user-cog"></i> Users</a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>Dashboard</h1>
            <div class="user-info">
                <span>Welcome, <?php echo $currentUser['full_name']; ?></span>
            </div>
        </header>

        <div class="content">
            <?php
            require_once 'classes/JobCard.php';
            $jobCard = new JobCard();
            $stats = $jobCard->getDashboardStats();
            ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_jobs']; ?></h3>
                        <p>Total Jobs</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['pending_jobs']; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-spinner"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['in_progress_jobs']; ?></h3>
                        <p>In Progress</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['completed_today']; ?></h3>
                        <p>Completed Today</p>
                    </div>
                </div>
            </div>

            <div class="recent-jobs">
                <h2>Recent Job Cards</h2>
                <?php
                $recentJobs = $jobCard->getAll();
                $recentJobs = array_slice($recentJobs, 0, 10);
                ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Job No</th>
                            <th>Vehicle</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentJobs as $job): ?>
                        <tr>
                            <td><?php echo $job['job_card_number']; ?></td>
                            <td><?php echo $job['vehicle_number']; ?> (<?php echo $job['brand'] . ' ' . $job['model']; ?>)</td>
                            <td><?php echo $job['customer_name']; ?></td>
                            <td><?php echo $job['service_type']; ?></td>
                            <td><span class="status-badge <?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span></td>
                            <td><?php echo date('d-m-Y', strtotime($job['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentJobs)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No job cards found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>