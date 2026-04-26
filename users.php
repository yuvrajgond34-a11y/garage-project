<?php
// Users page (Admin only)
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';

$user = new User();

if (!$user->hasRole('admin')) {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $data = [
            'username' => $_POST['username'],
            'full_name' => $_POST['full_name'],
            'email' => $_POST['email'],
            'phone' => $_POST['phone'],
            'role' => $_POST['role'],
            'status' => $_POST['status']
        ];

        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        }

        if ($_POST['action'] === 'create') {
            try {
                $user->create($data);
                $message = 'User added successfully';
            } catch (Exception $e) {
                $error = 'Error adding user: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'update' && isset($_POST['id'])) {
            try {
                $user->update($_POST['id'], $data);
                $message = 'User updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating user: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    if ($_GET['delete'] == $_SESSION['user_id']) {
        $error = 'You cannot delete your own account';
    } else {
        try {
            $user->delete($_GET['delete']);
            $message = 'User deleted successfully';
        } catch (Exception $e) {
            $error = 'Error deleting user: ' . $e->getMessage();
        }
    }
}

$users = $user->getAll();
$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - <?php echo APP_NAME; ?></title>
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
            <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
            <a href="users.php" class="active"><i class="fas fa-user-cog"></i> Users</a>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>Users Management</h1>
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
                <button class="btn btn-primary" onclick="showModal('add-user')">
                    <i class="fas fa-plus"></i> Add User
                </button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo $u['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($u['email'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                        <td><span class="badge"><?php echo ucfirst($u['role']); ?></span></td>
                        <td><span class="status-badge <?php echo $u['status']; ?>"><?php echo ucfirst($u['status']); ?></span></td>
                        <td>
                            <button class="btn-icon" onclick="editUser(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars(json_encode($u)); ?>')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <a href="?delete=<?php echo $u['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div id="add-user" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('add-user')">&times;</span>
            <h2>Add User</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password <?php echo isset($_POST['action']) && $_POST['action'] === 'update' ? '(leave blank to keep)' : '*'; ?></label>
                        <input type="password" name="password" id="password-field">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role">
                            <option value="admin">Admin</option>
                            <option value="manager">Manager</option>
                            <option value="mechanic">Mechanic</option>
                            <option value="receptionist">Receptionist</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save User</button>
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
        function editUser(id, data) {
            data = JSON.parse(data);
            document.getElementById('edit-id').value = id;
            document.querySelector('#add-user form input[name="action"]').value = 'update';
            document.querySelector('#add-user h2').textContent = 'Edit User';
            document.querySelector('#add-user input[name="username"]').value = data.username;
            document.querySelector('#add-user input[name="password"]').value = '';
            document.getElementById('password-field').required = false;
            document.querySelector('#add-user input[name="full_name"]').value = data.full_name;
            document.querySelector('#add-user input[name="email"]').value = data.email || '';
            document.querySelector('#add-user input[name="phone"]').value = data.phone || '';
            document.querySelector('#add-user select[name="role"]').value = data.role;
            document.querySelector('#add-user select[name="status"]').value = data.status;
            showModal('add-user');
        }
    </script>
</body>
</html>