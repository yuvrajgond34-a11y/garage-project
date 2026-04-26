<?php
// Invoices page
require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Invoice.php';
require_once 'classes/JobCard.php';

$user = new User();
$invoice = new Invoice();
$jobCard = new JobCard();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $jobCardId = $_POST['job_card_id'];
            $totals = $jobCard->getJobCardTotal($jobCardId);
            
            $taxRate = 18; // GST 18%
            $subtotal = $totals['total'];
            $taxAmount = $subtotal * ($taxRate / 100);
            $total = $subtotal + $taxAmount;
            
            $data = [
                'job_card_id' => $jobCardId,
                'invoice_date' => date('Y-m-d'),
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
                'payment_status' => 'pending'
            ];
            
            try {
                $invoice->create($data);
                $message = 'Invoice created successfully';
            } catch (Exception $e) {
                $error = 'Error creating invoice: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'record_payment' && isset($_POST['invoice_id'])) {
            try {
                $invoice->recordPayment($_POST['invoice_id'], $_POST['amount'], $_POST['payment_method'], $_POST['reference']);
                $message = 'Payment recorded successfully';
            } catch (Exception $e) {
                $error = 'Error recording payment: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    try {
        $invoice->delete($_GET['delete']);
        $message = 'Invoice deleted successfully';
    } catch (Exception $e) {
        $error = 'Error deleting invoice: ' . $e->getMessage();
    }
}

// Get filter
$status = $_GET['status'] ?? '';
$invoices = $status ? $invoice->getAll($status) : $invoice->getAll();

// Get job cards without invoices
$allJobCards = $jobCard->getAll();
$jobCardsWithoutInvoice = [];
foreach ($allJobCards as $jc) {
    $existingInvoice = $invoice->getByJobCardId($jc['id']);
    if (!$existingInvoice && ($jc['status'] === 'completed' || $jc['status'] === 'delivered')) {
        $jobCardsWithoutInvoice[] = $jc;
    }
}

$currentUser = $user->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoices - <?php echo APP_NAME; ?></title>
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
            <a href="invoices.php" class="active"><i class="fas fa-file-invoice"></i> Invoices</a>
            <a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
            <?php if ($user->hasRole('admin')): ?>
            <a href="users.php"><i class="fas fa-user-cog"></i> Users</a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="main-content">
        <header>
            <h1>Invoices</h1>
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
                    <a href="?status=partial" class="<?php echo $status === 'partial' ? 'active' : ''; ?>">Partial</a>
                    <a href="?status=paid" class="<?php echo $status === 'paid' ? 'active' : ''; ?>">Paid</a>
                </div>
                <?php if (!empty($jobCardsWithoutInvoice)): ?>
                <button class="btn btn-primary" onclick="showModal('create-invoice')">
                    <i class="fas fa-plus"></i> Create Invoice
                </button>
                <?php endif; ?>
            </div>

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
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td><strong><?php echo $inv['invoice_number']; ?></strong></td>
                        <td><?php echo $inv['job_card_number']; ?></td>
                        <td><?php echo htmlspecialchars($inv['vehicle_number']); ?></td>
                        <td><?php echo htmlspecialchars($inv['customer_name']); ?></td>
                        <td><?php echo number_format($inv['total_amount'], 2); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($inv['invoice_date'])); ?></td>
                        <td><span class="status-badge <?php echo $inv['payment_status']; ?>"><?php echo ucfirst($inv['payment_status']); ?></span></td>
                        <td>
                            <button class="btn-icon" onclick="viewInvoice(<?php echo $inv['id']; ?>)" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if ($inv['payment_status'] !== 'paid'): ?>
                            <button class="btn-icon" onclick="recordPayment(<?php echo $inv['id']; ?>, <?php echo $inv['total_amount']; ?>)" title="Record Payment">
                                <i class="fas fa-rupee-sign"></i>
                            </button>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $inv['id']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($invoices)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No invoices found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Invoice Modal -->
    <div id="create-invoice" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('create-invoice')">&times;</span>
            <h2>Create Invoice</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label>Select Job Card *</label>
                    <select name="job_card_id" required>
                        <option value="">Select Job Card</option>
                        <?php foreach ($jobCardsWithoutInvoice as $jc): ?>
                        <?php $totals = $jobCard->getJobCardTotal($jc['id']); ?>
                        <option value="<?php echo $jc['id']; ?>">
                            <?php echo $jc['job_card_number']; ?> - <?php echo $jc['vehicle_number']; ?> (<?php echo $jc['customer_name']; ?>) - ₹<?php echo number_format($totals['total'], 2); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="text-muted">Invoice will be generated with 18% GST tax.</p>
                <button type="submit" class="btn btn-primary">Generate Invoice</button>
            </form>
        </div>
    </div>

    <!-- View Invoice Modal -->
    <div id="view-invoice" class="modal">
        <div class="modal-content modal-lg">
            <span class="close" onclick="hideModal('view-invoice')">&times;</span>
            <h2>Invoice Details</h2>
            <div id="invoice-details"></div>
        </div>
    </div>

    <!-- Record Payment Modal -->
    <div id="record-payment" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('record-payment')">&times;</span>
            <h2>Record Payment</h2>
            <form method="POST">
                <input type="hidden" name="action" value="record_payment">
                <input type="hidden" name="invoice_id" id="payment-invoice-id">
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" name="amount" id="payment-amount" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" required>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="upi">UPI</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="online">Online</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Reference/Transaction ID</label>
                    <input type="text" name="reference" placeholder="Optional">
                </div>
                <button type="submit" class="btn btn-primary">Record Payment</button>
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
        function viewInvoice(id) {
            // This would typically fetch data via AJAX
            showModal('view-invoice');
        }
        function recordPayment(id, amount) {
            document.getElementById('payment-invoice-id').value = id;
            document.getElementById('payment-amount').value = amount;
            showModal('record-payment');
        }
    </script>
</body>
</html>