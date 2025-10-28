<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

// --- FORM SUBMISSION HANDLING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle ADDING a sale
    if (isset($_POST['add_sale'])) {
        $customer_name = $_POST['customer_name'];
        $product_type = $_POST['product_type'];
        $quantity = $_POST['quantity'];
        $amount = $_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $sale_date = $_POST['sale_date'];
        $farm_id = 1; // Assuming a default farm_id for now

        $stmt = $conn->prepare("INSERT INTO SALES (CustomerName, ProductType, Quantity, Amount, PaymentMethod, SaleDate, FarmID) VALUES (?, ?, ?, ?, ?, ?, ?)");
        // types: CustomerName(s), ProductType(s), Quantity(s), Amount(d), PaymentMethod(s), SaleDate(s), FarmID(i)
        $stmt->bind_param("sssdssi", $customer_name, $product_type, $quantity, $amount, $payment_method, $sale_date, $farm_id);
        
        if ($stmt->execute()) {
            header("Location: sales.php?success=add");
            exit();
        } else {
            die("Error recording sale: " . $stmt->error);
        }
        $stmt->close();
    }
}

    if (isset($_POST['edit_sale'])) {
        $sale_id = $_POST['edit_sale_id'];
        $customer_name = $_POST['edit_customer_name'];
        $product_type = $_POST['edit_product_type'];
        $quantity = $_POST['edit_quantity'];
        $amount = $_POST['edit_amount'];
        $payment_method = $_POST['edit_payment_method'];
        $sale_date = $_POST['edit_sale_date'];

        // Update the correct record by SaleID and ensure bind types match the parameters:
        // CustomerName(s), ProductType(s), Quantity(s), Amount(d), PaymentMethod(s), SaleDate(s), SaleID(i)
        $stmt = $conn->prepare("UPDATE SALES SET CustomerName = ?, ProductType = ?, Quantity = ?, Amount = ?, PaymentMethod = ?, SaleDate = ? WHERE SaleID = ?");
        $stmt->bind_param("sssdssi", $customer_name, $product_type, $quantity, $amount, $payment_method, $sale_date, $sale_id);        
        if ($stmt->execute()) {
            header("Location: sales.php?success=edit");
            exit();
        } else {
            die("Error updating sale: " . $stmt->error);
        }
        $stmt->close();
    }
    

    // Handle DELETING a sale (soft delete)
    if (isset($_POST['delete_sale'])) {
        $sale_id = $_POST['sale_id_to_delete'];

        $stmt = $conn->prepare("UPDATE SALES SET IsDeleted = TRUE WHERE SaleID = ?");
        $stmt->bind_param("i", $sale_id);
        
        if ($stmt->execute()) {
            header("Location: sales.php?success=delete");
            exit();
        } else {
            die("Error deleting sale: " . $stmt->error);
        }
        $stmt->close();
    }

// --- DATA FETCHING ---
$total_sales = 0;
$total_expenses = 0;

// Fetch total sales (only non-deleted)
if ($sales_result = $conn->query("SELECT SUM(Amount) as total_sales FROM SALES WHERE IsDeleted = FALSE")) {
    $total_sales = $sales_result->fetch_assoc()['total_sales'] ?? 0;
}

// Fetch total expenses (only non-deleted)
if ($expenses_result = $conn->query("SELECT SUM(Amount) as total_expenses FROM EXPENSE WHERE IsDeleted = FALSE")) {
    $total_expenses = $expenses_result->fetch_assoc()['total_expenses'] ?? 0;
}

// Calculate net profit and profit margin
$net_profit = $total_sales - $total_expenses;
$profit_margin = ($total_sales > 0) ? ($net_profit / $total_sales) * 100 : 0;

// Fetch sales records that are NOT soft-deleted
$sales_records_result = $conn->query("SELECT * FROM SALES WHERE IsDeleted = FALSE ORDER BY SaleDate DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Sales Records</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
      tailwind.config = { darkMode: 'class', theme: { extend: { fontFamily: { 'sans': ['Inter', 'sans-serif'] }, colors: { 'poultrix-green': '#10B981', 'poultrix-red': '#EF4444', 'poultrix-sidebar': '#F0FDF4', 'poultrix-content-bg': '#F9FAFB' } } } }
    </script>
    <style>
        .modal {
            transition: opacity 0.25s ease;
        }
        .modal-content {
            transition: transform 0.25s ease;
        }
    </style>
</head>
<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">
    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>

    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        <main class="flex-1 p-6 overflow-y-auto">
            
            <div>
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Financial Management</h1>
                        <p class="text-gray-500 mt-1 dark:text-gray-400">Track sales, expenses, and financial performance</p>
                    </div>
                    <div class="flex gap-2">
                        <button id="exportReportBtn" class="text-sm font-semibold text-gray-700 bg-white dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 border border-gray-300 px-4 py-2 rounded-lg hover:bg-gray-50">⬇ Export Report</button>
                        <button id="addSaleBtn" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700">+ Add Sale</button>
                    </div>
                </div>
                <nav class="flex gap-6 border-b border-gray-200">
                    <a href="financialOverview.php" class="pb-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Overview</a>
                    <a href="sales.php" class="pb-2 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Sales Records</a>
                    <a href="expenses.php" class="pb-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Expense Records</a>
                </nav>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-6">
                 <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-green-100 rounded-full text-xl">📈</div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Sales</p>
                        <p class="text-2xl font-bold text-green-600 dark:text-gray-100">₱<?php echo number_format($total_sales, 2); ?></p>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-red-100 rounded-full text-xl">💸</div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Expenses</p>
                        <p class="text-2xl font-bold text-red-600 dark:text-gray-100">₱<?php echo number_format($total_expenses, 2); ?></p>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-blue-100 rounded-full text-xl">💰</div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Net Profit</p>
                        <p class="text-2xl font-bold text-blue-600 dark:text-gray-100">₱<?php echo number_format($net_profit, 2); ?></p>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-purple-100 rounded-full text-xl">📊</div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Profit Margin</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-6 rounded-xl border border-gray-200 shadow-sm mt-6">
                <h3 class="font-semibold text-lg text-gray-800 mb-4 dark:text-gray-100 mb-4">All Sales Records</h3>
                <div class="space-y-3">
                    <?php if ($sales_records_result && $sales_records_result->num_rows > 0): ?>
                        <?php while($row = $sales_records_result->fetch_assoc()): ?>
                            <div class="flex items-center p-3 rounded-lg border border-gray-200 dark:border-gray-700 dark:hover:bg-gray-800">
                                <div class="text-lg p-2 bg-green-50 rounded-lg mr-4 dark:bg-green-900/50 dark:text-green-300">📈</div>
                                <div class="flex-1">
                                    <p class="font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($row["CustomerName"]); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($row["SaleDate"])); ?> • <?php echo htmlspecialchars($row["PaymentMethod"]); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-green-600 dark:text-green-400">₱<?php echo number_format($row["Amount"], 2); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($row["ProductType"]); ?> • <?php echo htmlspecialchars($row["Quantity"]); ?></p>
                                </div>
                                <div class="flex ml-4">
                                        <button class="edit-btn text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400"
                                            data-id="<?php echo $row['SaleID']; ?>"
                                            data-date="<?php echo date('Y-m-d', strtotime($row['SaleDate'])); ?>"
                                            data-customer="<?php echo htmlspecialchars($row['CustomerName']); ?>"
                                            data-product="<?php echo htmlspecialchars($row['ProductType']); ?>"
                                            data-quantity="<?php echo htmlspecialchars($row['Quantity']); ?>"
                                            data-amount="<?php echo $row['Amount']; ?>"
                                            data-payment="<?php echo htmlspecialchars($row['PaymentMethod']); ?>">
                                            ✏️
                                        </button>
                                        <button class="delete-btn ml-2 text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400"
                                            data-id="<?php echo $row["SaleID"]; ?>"
                                            data-customer="<?php echo htmlspecialchars($row['CustomerName']); ?>">
                                            🗑️
                                        </button>
                                  </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class='text-center text-gray-500 p-4 dark:text-gray-400'>No sales records found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Sale Modal -->
<div id="addSaleModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
    <div id="addSaleModalPanel" class="bg-white dark:bg-gray-900 dark:border-gray-700 p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
        <div class="flex justify-between items-center mb-4">
            {/* Added dark:text-gray-100 to heading for dark mode consistency */}
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Record New Sale</h2>
            {/* Added dark mode styles to close button */}
            <button class="close-modal-btn text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-300 text-3xl leading-none">&times;</button>
        </div>
        <form action="sales.php" method="POST" class="space-y-4 text-sm mt-6">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    {/* Added dark:text-gray-300 to label */}
                    <label class="font-medium text-gray-700 dark:text-gray-300">Sale Date</label>
                    <input type="date" name="sale_date" value="<?php echo date('Y-m-d'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/>
                </div>
                <div>
                    {/* Added dark:text-gray-300 to label */}
                    <label class="font-medium text-gray-700 dark:text-gray-300">Customer Name</label>
                    <input type="text" name="customer_name" placeholder="e.g., John Doe" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    {/* Added dark:text-gray-300 to label */}
                    <label class="font-medium text-gray-700 dark:text-gray-300">Product Type</label>
                    <select name="product_type" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                        <option value="">Select product</option>
                        <option>Eggs</option>
                        <option>Broiler Chicken</option>
                        <option>Layer Hens</option>
                    </select>
                </div>
                <div>
                    {/* Added dark:text-gray-300 to label */}
                    <label class="font-medium text-gray-700 dark:text-gray-300">Quantity</label>
                    <input type="text" name="quantity" placeholder="e.g., 1000 pieces" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    {/* Added dark:text-gray-300 to label */}
                    <label class="font-medium text-gray-700 dark:text-gray-300">Amount (₱)</label>
                    <input type="number" name="amount" placeholder="0.00" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>
                <div>
                    {/* Added dark:text-gray-300 to label */}
                    <label class="font-medium text-gray-700 dark:text-gray-300">Payment Method</label>
                    <select name="payment_method" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                        <option value="">Select method</option>
                        <option>Cash</option>
                        <option>Bank Transfer</option>
                        <option>Check</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-4">
                 <button type="button" class="cancel-modal-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                 <button type="submit" name="add_sale" class="px-6 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Record Sale</button>
            </div>
        </form>
    </div>
</div>

    <!-- Delete Sale Modal -->
    <div id="deleteSaleModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="deleteSaleModalPanel" class="bg-white dark:bg-gray-900 dark:border-gray-700 p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
            <div class="text-center">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-4">Confirm Deletion</h2>
                <p class="text-gray-500 mt-2 dark:text-gray-400">Are you sure you want to delete this sales record?</p>
                <p id="saleToDelete" class="font-semibold text-gray-400 mt-1"></p>
                <form action="sales.php" method="POST" class="mt-6">
                    <input type="hidden" name="sale_id_to_delete" id="sale_id_to_delete">
                    <div class="flex justify-center gap-4">
                        <button type="button" class="cancel-modal-btn px-6 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                        <button type="submit" name="delete_sale" class="px-6 py-2 rounded-lg bg-poultrix-red text-white font-semibold hover:bg-red-700">Yes, Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Sale Modal -->
     <div id="editSaleModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="editSaleModalPanel" class="bg-white dark:bg-gray-900 dark:border-gray-700 p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
             <div class="flex justify-between items-center mb-4">
                 <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-4">Edit Sale</h2>
                 <button class="close-modal-btn text-gray-500 hover:text-gray-800 text-3xl leading-none">&times;</button>
             </div>
            <form id="editForm" action="sales.php" method="POST" class="space-y-4 text-sm mt-6">
                <input type="hidden" name="edit_sale_id" id="edit_sale_id">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="font-medium text-gray-700">Sale Date</label>
                        <input type="date" name="edit_sale_date" id="edit_sale_date" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/>
                    </div>
                    <div>
                        <label class="font-medium text-gray-700">Customer Name</label>
                        <input type="text" name="edit_customer_name" id="edit_customer_name" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="font-medium text-gray-700">Product Type</label>
                        <select name="edit_product_type" id="edit_product_type" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                            <option value="">Select product</option>
                            <option>Eggs</option>
                            <option>Broiler Chicken</option>
                            <option>Layer Hens</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-medium text-gray-700">Quantity</label>
                        <input type="text" name="edit_quantity" id="edit_quantity" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="font-medium text-gray-700">Amount (₱)</label>
                        <input type="number" name="edit_amount" id="edit_amount" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/>
                    </div>
                    <div>
                        <label class="font-medium text-gray-700">Payment Method</label>
                        <select name="edit_payment_method" id="edit_payment_method" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                            <option value="">Select method</option>
                            <option>Cash</option>
                            <option>Bank Transfer</option>
                            <option>Check</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4">
                     <button type="button" class="cancel-modal-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                     <button type="submit" name="edit_sale" class="px-6 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Update Sale</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Export Report Modal -->
    <div id="exportModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white dark:bg-gray-900 dark:border-gray-700 rounded-2xl shadow-lg w-full max-w-sm p-6 relative transform scale-95">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-400">Export Report</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Select the format for your report.</p>
                </div>
                <button onclick="closeExportModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
            </div>
            <div class="flex justify-around mt-6">
                <button onclick="exportReport('csv')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                    <span>CSV</span>
                </button>
                <button onclick="exportReport('pdf')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>PDF</span>
                </button>
                <button onclick="exportReport('excel')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2h-2m-4-4h4a2 2 0 012 2v10m-6-2H7a2 2 0 01-2-2V7a2 2 0 012-2h2"></path></svg>
                    <span>Excel</span>
                </button>
            </div>
        </div>
    </div>
    
    <?php $conn->close(); ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Generic Modal Handler ---
        const handleModal = (modalId, openTriggers, options = {}) => {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            const modalPanel = modal.querySelector('div[id$="Panel"], .modal-content'); 
            const closeBtns = modal.querySelectorAll('.close-modal-btn, .cancel-modal-btn');

            const open = (triggerBtn) => {
                if (options.onOpen) {
                    options.onOpen(triggerBtn);
                }
                modal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    modal.classList.remove('opacity-0');
                    if(modalPanel) modalPanel.classList.remove('opacity-0', 'scale-95');
                });
            };
            
            const close = () => {
                modal.classList.add('opacity-0');
                if(modalPanel) modalPanel.classList.add('opacity-0', 'scale-95');
                setTimeout(() => modal.classList.add('hidden'), 300);
            };

            document.querySelectorAll(openTriggers).forEach(btn => btn.addEventListener('click', (e) => {
                e.preventDefault();
                open(btn);
            }));
            
            closeBtns.forEach(btn => btn.addEventListener('click', close));
            modal.addEventListener('click', e => { if (e.target === modal) close(); });
        };
        
        // --- Initialize All Modals ---
        handleModal('addSaleModal', '#addSaleBtn');
        
        // Edit Sale Modal
        handleModal('editSaleModal', '.edit-btn', {
            onOpen: (triggerBtn) => {
                document.getElementById('edit_sale_id').value = triggerBtn.dataset.id;
                document.getElementById('edit_sale_date').value = triggerBtn.dataset.date;
                document.getElementById('edit_customer_name').value = triggerBtn.dataset.customer;
                document.getElementById('edit_product_type').value = triggerBtn.dataset.product;
                document.getElementById('edit_quantity').value = triggerBtn.dataset.quantity;
                document.getElementById('edit_amount').value = triggerBtn.dataset.amount;
                document.getElementById('edit_payment_method').value = triggerBtn.dataset.payment;
            }
        });

        handleModal('deleteSaleModal', '.delete-btn', {
            onOpen: (triggerBtn) => {
                document.getElementById('sale_id_to_delete').value = triggerBtn.dataset.id;
                document.getElementById('saleToDelete').textContent = `Sale for "${triggerBtn.dataset.customer}"`;
            }
        });

        // Export Modal
        const exportModal = document.getElementById('exportModal');
        const exportReportBtn = document.getElementById('exportReportBtn');
        exportReportBtn.addEventListener('click', () => {
            exportModal.classList.remove('hidden');
            setTimeout(() => {
                exportModal.classList.remove('opacity-0');
                exportModal.querySelector('.modal-content').classList.remove('scale-95');
            }, 10);
        });

        window.closeExportModal = function() {
            exportModal.classList.add('opacity-0');
            exportModal.querySelector('.modal-content').classList.add('scale-95');
            setTimeout(() => {
                exportModal.classList.add('hidden');
            }, 250);
        }

        window.exportReport = function(format) {
            window.location.href = `../reports/export.php?report=Sales&format=${format}`;
            closeExportModal();
        }
    });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>