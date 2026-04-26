<?php
// Customers page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Customer.php';

$user = new User();
$customer = new Customer();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $data = [
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'address' => $_POST['address'],
            'city' => $_POST['city'],
            'state' => $_POST['state'],
            'pincode' => $_POST['pincode']
        ];

        if ($_POST['action'] === 'create') {
            try {
                $customer->create($data);
                $message = 'Customer added successfully';
            } catch (Exception $e) {
                $error = 'Error adding customer: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'update' && isset($_POST['id'])) {
            try {
                $customer->update($_POST['id'], $data);
                $message = 'Customer updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating customer: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $customer->delete($_GET['delete']);
        $message = 'Customer deleted successfully';
    } catch (Exception $e) {
        $error = 'Error deleting customer: ' . $e->getMessage();
    }
}

// Get search query
$search = $_GET['search'] ?? '';
$customers = $search ? $customer->search($search) : $customer->getAll();

$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - <?php echo APP_NAME; ?></title>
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
            <a href="customers.php" class="active"><i class="fas fa-users"></i> Customers</a>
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
            <h1>Customers</h1>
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
                    <input type="text" name="search" placeholder="Search customers..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-primary" onclick="showModal('add-customer')">
                    <i class="fas fa-plus"></i> Add Customer
                </button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>City</th>
                        <th>Vehicles</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?php echo $c['id']; ?></td>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td><?php echo htmlspecialchars($c['phone']); ?></td>
                        <td><?php echo htmlspecialchars($c['email'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($c['city'] ?? '-'); ?></td>
                        <td><?php echo $customer->getVehicleCount($c['id']); ?></td>
                        <td>
                            <button class="btn-icon" onclick="editCustomer(<?php echo $c['id']; ?>, '<?php echo htmlspecialchars(json_encode($c)); ?>')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo $c['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No customers found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Customer Modal -->
    <div id="add-customer" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('add-customer')">&times;</span>
            <h2>Add Customer</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="text" name="phone" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" name="state">
                    </div>
                    <div class="form-group">
                        <label>Pincode</label>
                        <input type="text" name="pincode">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Customer</button>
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
        function editCustomer(id, data) {
            data = JSON.parse(data);
            document.getElementById('edit-id').value = id;
            document.querySelector('#add-customer form input[name="action"]').value = 'update';
            document.querySelector('#add-customer h2').textContent = 'Edit Customer';
            document.querySelector('#add-customer input[name="name"]').value = data.name;
            document.querySelector('#add-customer input[name="phone"]').value = data.phone;
            document.querySelector('#add-customer input[name="email"]').value = data.email || '';
            document.querySelector('#add-customer input[name="city"]').value = data.city || '';
            document.querySelector('#add-customer input[name="state"]').value = data.state || '';
            document.querySelector('#add-customer input[name="pincode"]').value = data.pincode || '';
            document.querySelector('#add-customer textarea[name="address"]').value = data.address || '';
            showModal('add-customer');
        }
    </script>
</body>
</html>