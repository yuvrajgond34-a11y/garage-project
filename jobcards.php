<?php
// Job Cards page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/JobCard.php';
require_once 'classes/Vehicle.php';
require_once 'classes/Service.php';
require_once 'classes/Parts.php';

$user = new User();
$jobCard = new JobCard();
$vehicle = new Vehicle();
$service = new Service();
$parts = new Parts();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $data = [
                'vehicle_id' => $_POST['vehicle_id'],
                'customer_id' => $_POST['customer_id'],
                'service_type' => $_POST['service_type'],
                'complaint' => $_POST['complaint'],
                'km_reading' => $_POST['km_reading'],
                'fuel_level' => $_POST['fuel_level'],
                'estimated_completion' => $_POST['estimated_completion']
            ];
            try {
                $jobCardId = $jobCard->create($data);
                $message = 'Job Card created successfully';
            } catch (Exception $e) {
                $error = 'Error creating job card: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'update_status' && isset($_POST['id'])) {
            try {
                $jobCard->updateStatus($_POST['id'], $_POST['status']);
                $message = 'Status updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating status: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'add_service' && isset($_POST['job_card_id'])) {
            try {
                $jobCard->addService($_POST['job_card_id'], $_POST['service_id'], $_POST['quantity']);
                $message = 'Service added successfully';
            } catch (Exception $e) {
                $error = 'Error adding service: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'add_part' && isset($_POST['job_card_id'])) {
            try {
                $jobCard->addPart($_POST['job_card_id'], $_POST['part_id'], $_POST['quantity']);
                $message = 'Part added successfully';
            } catch (Exception $e) {
                $error = 'Error adding part: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $jobCard->delete($_GET['delete']);
        $message = 'Job Card deleted successfully';
    } catch (Exception $e) {
        $error = 'Error deleting job card: ' . $e->getMessage();
    }
}

// Get filter
$status = $_GET['status'] ?? '';
$jobCards = $status ? $jobCard->getAll($status) : $jobCard->getAll();
$vehicles = $vehicle->getAll();
$services = $service->getAll();
$allParts = $parts->getAll();

$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Cards - <?php echo APP_NAME; ?></title>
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
            <a href="jobcards.php" class="active"><i class="fas fa-clipboard-list"></i> Job Cards</a>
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
            <h1>Job Cards</h1>
            <div class="user-info">
                <span>Welcome, <?php echo $currentUser['full_name']; ?></span>
            </div>
        </header>

        <div class="content">
            <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="toolbar">
                <div class="filter-tabs">
                    <a href="?" class="<?php echo $status === '' ? 'active' : ''; ?>">All</a>
                    <a href="?status=pending" class="<?php echo $status === 'pending' ? 'active' : ''; ?>">Pending</a>
                    <a href="?status=in_progress" class="<?php echo $status === 'in_progress' ? 'active' : ''; ?>">In Progress</a>
                    <a href="?status=completed" class="<?php echo $status === 'completed' ? 'active' : ''; ?>">Completed</a>
                    <a href="?status=delivered" class="<?php echo $status === 'delivered' ? 'active' : ''; ?>">Delivered</a>
                </div>
                <button class="btn btn-primary" onclick="showModal('add-jobcard')">
                    <i class="fas fa-plus"></i> New Job Card
                </button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Job No</th>
                        <th>Vehicle</th>
                        <th>Customer</th>
                        <th>Service Type</th>
                        <th>Status</th>
                        <th>Est. Completion</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobCards as $jc): ?>
                    <tr>
                        <td><strong><?php echo $jc['job_card_number']; ?></strong></td>
                        <td><?php echo htmlspecialchars($jc['vehicle_number']); ?><br><small><?php echo $jc['brand'] . ' ' . $jc['model']; ?></small></td>
                        <td><?php echo htmlspecialchars($jc['customer_name']); ?><br><small><?php echo $jc['customer_phone']; ?></small></td>
                        <td><?php echo htmlspecialchars($jc['service_type']); ?></td>
                        <td><span class="status-badge <?php echo $jc['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $jc['status'])); ?></span></td>
                        <td><?php echo $jc['estimated_completion'] ? date('d-m-Y H:i', strtotime($jc['estimated_completion'])) : '-'; ?></td>
                        <td>
                            <button class="btn-icon" onclick="viewJobCard(<?php echo $jc['id']; ?>)" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="?delete=<?php echo $jc['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($jobCards)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No job cards found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Job Card Modal -->
    <div id="add-jobcard" class="modal">
        <div class="modal-content modal-lg">
            <span class="close" onclick="hideModal('add-jobcard')">&times;</span>
            <h2>Create Job Card</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-row">
                    <div class="form-group">
                        <label>Vehicle *</label>
                        <select name="vehicle_id" id="vehicle-select" required onchange="loadCustomer()">
                            <option value="">Select Vehicle</option>
                            <?php foreach ($vehicles as $v): ?>
                            <option value="<?php echo $v['id']; ?>" data-customer="<?php echo $v['customer_id']; ?>"><?php echo htmlspecialchars($v['vehicle_number'] . ' - ' . $v['brand'] . ' ' . $v['model']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Customer ID</label>
                        <input type="text" name="customer_id" id="customer-id" readonly>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Service Type *</label>
                        <input type="text" name="service_type" required placeholder="e.g. General Service">
                    </div>
                    <div class="form-group">
                        <label>KM Reading</label>
                        <input type="number" name="km_reading" placeholder="Current odometer reading">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Fuel Level</label>
                        <select name="fuel_level">
                            <option value="">Select</option>
                            <option value="Empty">Empty</option>
                            <option value="1/4">1/4</option>
                            <option value="1/2">1/2</option>
                            <option value="3/4">3/4</option>
                            <option value="Full">Full</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Est. Completion</label>
                        <input type="datetime-local" name="estimated_completion">
                    </div>
                </div>
                <div class="form-group">
                    <label>Complaint/Notes</label>
                    <textarea name="complaint" rows="3" placeholder="Describe the issue or service required"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Job Card</button>
            </form>
        </div>
    </div>

    <!-- View Job Card Modal -->
    <div id="view-jobcard" class="modal">
        <div class="modal-content modal-lg">
            <span class="close" onclick="hideModal('view-jobcard')">&times;</span>
            <h2>Job Card Details</h2>
            <div id="jobcard-details"></div>
        </div>
    </div>

    <script>
        function showModal(id) {
            document.getElementById(id).style.display = 'block';
        }
        function hideModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        function loadCustomer() {
            var select = document.getElementById('vehicle-select');
            var option = select.options[select.selectedIndex];
            var customerId = option.getAttribute('data-customer');
            document.getElementById('customer-id').value = customerId || '';
        }
        function viewJobCard(id) {
            // This would typically fetch data via AJAX
            showModal('view-jobcard');
        }
    </script>
</body>
</html>