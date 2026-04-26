<?php
// Parts/Inventory page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Parts.php';

$user = new User();
$parts = new Parts();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $data = [
            'part_number' => $_POST['part_number'],
            'part_name' => $_POST['part_name'],
            'category' => $_POST['category'],
            'brand' => $_POST['brand'],
            'vehicle_compatibility' => $_POST['vehicle_compatibility'],
            'unit_price' => $_POST['unit_price'],
            'selling_price' => $_POST['selling_price'],
            'quantity_in_stock' => $_POST['quantity_in_stock'],
            'min_stock_level' => $_POST['min_stock_level'],
            'location' => $_POST['location'],
            'is_active' => $_POST['is_active']
        ];

        if ($_POST['action'] === 'create') {
            try {
                $parts->create($data);
                $message = 'Part added successfully';
            } catch (Exception $e) {
                $error = 'Error adding part: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'update' && isset($_POST['id'])) {
            try {
                $parts->update($_POST['id'], $data);
                $message = 'Part updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating part: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'add_stock' && isset($_POST['id'])) {
            try {
                $parts->updateStock($_POST['id'], $_POST['quantity']);
                $message = 'Stock added successfully';
            } catch (Exception $e) {
                $error = 'Error adding stock: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $parts->delete($_GET['delete']);
        $message = 'Part deleted successfully';
    } catch (Exception $e) {
        $error = 'Error deleting part: ' . $e->getMessage();
    }
}

// Get search query
$search = $_GET['search'] ?? '';
$allParts = $search ? $parts->search($search) : $parts->getAll(false);
$lowStock = $parts->getLowStock();
$totalValue = $parts->getTotalInventoryValue();

$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parts/Inventory - <?php echo APP_NAME; ?></title>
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
            <a href="parts.php" class="active"><i class="fas fa-cogs"></i> Parts</a>
            <a href="invoices.php"><i class="fas fa-file-invoice"></i> Invoices</a>
            <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
            <?php if ($user->hasRole('admin')): ?>
            <a href="users.php"><i class="fas fa-user-cog"></i> Users</a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>Parts/Inventory</h1>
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

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count($allParts); ?></h3>
                        <p>Total Parts</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count($lowStock); ?></h3>
                        <p>Low Stock</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>₹<?php echo number_format($totalValue, 0); ?></h3>
                        <p>Inventory Value</p>
                    </div>
                </div>
            </div>

            <div class="toolbar">
                <form method="GET" class="search-form">
                    <input type="text" name="search" placeholder="Search parts..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
                <button class="btn btn-primary" onclick="showModal('add-part')">
                    <i class="fas fa-plus"></i> Add Part
                </button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Part No</th>
                        <th>Part Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Stock</th>
                        <th>Unit Price (₹)</th>
                        <th>Selling Price (₹)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allParts as $p): ?>
                    <tr class="<?php echo $p['quantity_in_stock'] <= $p['min_stock_level'] ? 'low-stock' : ''; ?>">
                        <td><strong><?php echo htmlspecialchars($p['part_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($p['part_name']); ?></td>
                        <td><span class="badge"><?php echo htmlspecialchars($p['category']); ?></span></td>
                        <td><?php echo htmlspecialchars($p['brand']); ?></td>
                        <td>
                            <span class="<?php echo $p['quantity_in_stock'] <= $p['min_stock_level'] ? 'text-danger' : ''; ?>">
                                <?php echo $p['quantity_in_stock']; ?>
                            </span>
                            <small>(Min: <?php echo $p['min_stock_level']; ?>)</small>
                        </td>
                        <td><?php echo number_format($p['unit_price'], 2); ?></td>
                        <td><?php echo number_format($p['selling_price'], 2); ?></td>
                        <td>
                            <button class="btn-icon" onclick="editPart(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars(json_encode($p)); ?>')" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon" onclick="addStock(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['part_name']); ?>')" title="Add Stock">
                                <i class="fas fa-plus-circle"></i>
                            </button>
                            <a href="?delete=<?php echo $p['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($allParts)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No parts found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Part Modal -->
    <div id="add-part" class="modal">
        <div class="modal-content modal-lg">
            <span class="close" onclick="hideModal('add-part')">&times;</span>
            <h2>Add Part</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-row">
                    <div class="form-group">
                        <label>Part Number *</label>
                        <input type="text" name="part_number" required placeholder="e.g. ENG-001">
                    </div>
                    <div class="form-group">
                        <label>Part Name *</label>
                        <input type="text" name="part_name" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="Oil">Oil</option>
                            <option value="Filter">Filter</option>
                            <option value="Brakes">Brakes</option>
                            <option value="Battery">Battery</option>
                            <option value="Tyre">Tyre</option>
                            <option value="Ignition">Ignition</option>
                            <option value="Clutch">Clutch</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand" placeholder="e.g. Bosch">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Unit Price (₹)</label>
                        <input type="number" name="unit_price" min="0" step="0.01">
                    </div>
                    <div class="form-group">
                        <label>Selling Price (₹)</label>
                        <input type="number" name="selling_price" min="0" step="0.01">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity in Stock</label>
                        <input type="number" name="quantity_in_stock" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label>Min Stock Level</label>
                        <input type="number" name="min_stock_level" min="0" value="5">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" placeholder="e.g. Rack A-1">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active">
                            <option value="yes">Active</option>
                            <option value="no">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Vehicle Compatibility</label>
                    <textarea name="vehicle_compatibility" rows="2" placeholder="e.g. Maruti Swift, Hyundai i20"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Part</button>
            </form>
        </div>
    </div>

    <!-- Add Stock Modal -->
    <div id="add-stock" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('add-stock')">&times;</span>
            <h2>Add Stock</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_stock">
                <input type="hidden" name="id" id="stock-part-id">
                <div class="form-group">
                    <label>Part Name</label>
                    <input type="text" id="stock-part-name" readonly>
                </div>
                <div class="form-group">
                    <label>Quantity to Add</label>
                    <input type="number" name="quantity" min="1" required>
                </div>
                <button type="submit" class="btn btn-primary">Add Stock</button>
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
        function editPart(id, data) {
            data = JSON.parse(data);
            document.getElementById('edit-id').value = id;
            document.querySelector('#add-part form input[name="action"]').value = 'update';
            document.querySelector('#add-part h2').textContent = 'Edit Part';
            document.querySelector('#add-part input[name="part_number"]').value = data.part_number;
            document.querySelector('#add-part input[name="part_name"]').value = data.part_name;
            document.querySelector('#add-part select[name="category"]').value = data.category;
            document.querySelector('#add-part input[name="brand"]').value = data.brand || '';
            document.querySelector('#add-part input[name="unit_price"]').value = data.unit_price;
            document.querySelector('#add-part input[name="selling_price"]').value = data.selling_price;
            document.querySelector('#add-part input[name="quantity_in_stock"]').value = data.quantity_in_stock;
            document.querySelector('#add-part input[name="min_stock_level"]').value = data.min_stock_level;
            document.querySelector('#add-part input[name="location"]').value = data.location || '';
            document.querySelector('#add-part select[name="is_active"]').value = data.is_active;
            document.querySelector('#add-part textarea[name="vehicle_compatibility"]').value = data.vehicle_compatibility || '';
            showModal('add-part');
        }
        function addStock(id, name) {
            document.getElementById('stock-part-id').value = id;
            document.getElementById('stock-part-name').value = name;
            showModal('add-stock');
        }
    </script>
</body>
</html>