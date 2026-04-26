<?php
// Services page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Service.php';

$user = new User();
$service = new Service();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $data = [
            'service_name' => $_POST['service_name'],
            'description' => $_POST['description'],
            'category' => $_POST['category'],
            'estimated_time' => $_POST['estimated_time'],
            'base_price' => $_POST['base_price'],
            'is_active' => $_POST['is_active']
        ];

        if ($_POST['action'] === 'create') {
            try {
                $service->create($data);
                $message = 'Service added successfully';
            } catch (Exception $e) {
                $error = 'Error adding service: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'update' && isset($_POST['id'])) {
            try {
                $service->update($_POST['id'], $data);
                $message = 'Service updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating service: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $service->delete($_GET['delete']);
        $message = 'Service deleted successfully';
    } catch (Exception $e) {
        $error = 'Error deleting service: ' . $e->getMessage();
    }
}

$services = $service->getAll(false);
$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - <?php echo APP_NAME; ?></title>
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
            <a href="services.php" class="active"><i class="fas fa-tools"></i> Services</a>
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
            <h1>Services</h1>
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
                <button class="btn btn-primary" onclick="showModal('add-service')">
                    <i class="fas fa-plus"></i> Add Service
                </button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Service Name</th>
                        <th>Category</th>
                        <th>Est. Time (min)</th>
                        <th>Base Price (₹)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($s['service_name']); ?></strong><br><small><?php echo htmlspecialchars($s['description'] ?? ''); ?></small></td>
                        <td><span class="badge"><?php echo ucfirst($s['category']); ?></span></td>
                        <td><?php echo $s['estimated_time']; ?></td>
                        <td><?php echo number_format($s['base_price'], 2); ?></td>
                        <td><span class="status-badge <?php echo $s['is_active']; ?>"><?php echo $s['is_active'] === 'yes' ? 'Active' : 'Inactive'; ?></span></td>
                        <td>
                            <button class="btn-icon" onclick="editService(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars(json_encode($s)); ?>')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $s['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($services)): ?>
                    <tr>
                        <td colspan="6" class="text-center">No services found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Service Modal -->
    <div id="add-service" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('add-service')">&times;</span>
            <h2>Add Service</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Service Name *</label>
                        <input type="text" name="service_name" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="repair">Repair</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="inspection">Inspection</option>
                            <option value="emergency">Emergency</option>
                            <option value="accessory">Accessory</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Estimated Time (minutes)</label>
                        <input type="number" name="estimated_time" min="15" step="15">
                    </div>
                    <div class="form-group">
                        <label>Base Price (₹)</label>
                        <input type="number" name="base_price" min="0" step="0.01">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="is_active">
                        <option value="yes">Active</option>
                        <option value="no">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save Service</button>
            </form>
        </div>
    </div>

    <script>
        function showModal(id) {
            document.getElementById(id).style.display = 'block';
        }
        function hideModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        function editService(id, data) {
            data = JSON.parse(data);
            document.getElementById('edit-id').value = id;
            document.querySelector('#add-service form input[name="action"]').value = 'update';
            document.querySelector('#add-service h2').textContent = 'Edit Service';
            document.querySelector('#add-service input[name="service_name"]').value = data.service_name;
            document.querySelector('#add-service select[name="category"]').value = data.category;
            document.querySelector('#add-service input[name="estimated_time"]').value = data.estimated_time;
            document.querySelector('#add-service input[name="base_price"]').value = data.base_price;
            document.querySelector('#add-service textarea[name="description"]').value = data.description || '';
            document.querySelector('#add-service select[name="is_active"]').value = data.is_active;
            showModal('add-service');
        }
    </script>
</body>
</html>