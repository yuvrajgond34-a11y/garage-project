<?php
// Vehicles page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Vehicle.php';
require_once 'classes/Customer.php';

$user = new User();
$vehicle = new Vehicle();
$customer = new Customer();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $data = [
            'customer_id' => $_POST['customer_id'],
            'vehicle_number' => strtoupper($_POST['vehicle_number']),
            'brand' => $_POST['brand'],
            'model' => $_POST['model'],
            'vehicle_type' => $_POST['vehicle_type'],
            'registration_year' => $_POST['registration_year'],
            'chassis_number' => $_POST['chassis_number'],
            'engine_number' => $_POST['engine_number'],
            'fuel_type' => $_POST['fuel_type']
        ];

        if ($_POST['action'] === 'create') {
            if ($vehicle->checkVehicleNumber($data['vehicle_number'])) {
                $error = 'Vehicle number already exists';
            } else {
                try {
                    $vehicle->create($data);
                    $message = 'Vehicle added successfully';
                } catch (Exception $e) {
                    $error = 'Error adding vehicle: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] === 'update' && isset($_POST['id'])) {
            try {
                $vehicle->update($_POST['id'], $data);
                $message = 'Vehicle updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating vehicle: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $vehicle->delete($_GET['delete']);
        $message = 'Vehicle deleted successfully';
    } catch (Exception $e) {
        $error = 'Error deleting vehicle: ' . $e->getMessage();
    }
}

// Get search query
$search = $_GET['search'] ?? '';
$vehicles = $search ? $vehicle->search($search) : $vehicle->getAll();
$customers = $customer->getAll();

$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicles - <?php echo APP_NAME; ?></title>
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
            <a href="vehicles.php" class="active"><i class="fas fa-car"></i> Vehicles</a>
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
            <h1>Vehicles</h1>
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
                <form method="GET" class="search-form">
                    <input type="text" name="search" placeholder="Search vehicles..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-primary" onclick="showModal('add-vehicle')">
                    <i class="fas fa-plus"></i> Add Vehicle
                </button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Vehicle No</th>
                        <th>Brand/Model</th>
                        <th>Type</th>
                        <th>Fuel</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicles as $v): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($v['vehicle_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($v['brand'] . ' ' . $v['model']); ?></td>
                        <td><?php echo ucfirst($v['vehicle_type']); ?></td>
                        <td><?php echo ucfirst($v['fuel_type']); ?></td>
                        <td><?php echo htmlspecialchars($v['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($v['customer_phone']); ?></td>
                        <td>
                            <button class="btn-icon" onclick="editVehicle(<?php echo $v['id']; ?>, '<?php echo htmlspecialchars(json_encode($v)); ?>')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $v['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($vehicles)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No vehicles found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Vehicle Modal -->
    <div id="add-vehicle" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('add-vehicle')">&times;</span>
            <h2>Add Vehicle</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Customer *</label>
                        <select name="customer_id" required>
                            <option value="">Select Customer</option>
                            <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Vehicle Number *</label>
                        <input type="text" name="vehicle_number" required placeholder="e.g. MH01AB1234">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Brand *</label>
                        <input type="text" name="brand" required placeholder="e.g. Maruti">
                    </div>
                    <div class="form-group">
                        <label>Model *</label>
                        <input type="text" name="model" required placeholder="e.g. Swift">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Vehicle Type</label>
                        <select name="vehicle_type">
                            <option value="car">Car</option>
                            <option value="bike">Bike</option>
                            <option value="truck">Truck</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fuel Type</label>
                        <select name="fuel_type">
                            <option value="petrol">Petrol</option>
                            <option value="diesel">Diesel</option>
                            <option value="electric">Electric</option>
                            <option value="hybrid">Hybrid</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Registration Year</label>
                        <input type="number" name="registration_year" min="1990" max="2030">
                    </div>
                    <div class="form-group">
                        <label>Chassis Number</label>
                        <input type="text" name="chassis_number">
                    </div>
                </div>
                <div class="form-group">
                    <label>Engine Number</label>
                    <input type="text" name="engine_number">
                </div>
                <button type="submit" class="btn btn-primary">Save Vehicle</button>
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
        function editVehicle(id, data) {
            data = JSON.parse(data);
            document.getElementById('edit-id').value = id;
            document.querySelector('#add-vehicle form input[name="action"]').value = 'update';
            document.querySelector('#add-vehicle h2').textContent = 'Edit Vehicle';
            document.querySelector('#add-vehicle select[name="customer_id"]').value = data.customer_id;
            document.querySelector('#add-vehicle input[name="vehicle_number"]').value = data.vehicle_number;
            document.querySelector('#add-vehicle input[name="brand"]').value = data.brand;
            document.querySelector('#add-vehicle input[name="model"]').value = data.model;
            document.querySelector('#add-vehicle select[name="vehicle_type"]').value = data.vehicle_type;
            document.querySelector('#add-vehicle select[name="fuel_type"]').value = data.fuel_type;
            document.querySelector('#add-vehicle input[name="registration_year"]').value = data.registration_year;
            document.querySelector('#add-vehicle input[name="chassis_number"]').value = data.chassis_number || '';
            document.querySelector('#add-vehicle input[name="engine_number"]').value = data.engine_number || '';
            showModal('add-vehicle');
        }
    </script>
</body>
</html>