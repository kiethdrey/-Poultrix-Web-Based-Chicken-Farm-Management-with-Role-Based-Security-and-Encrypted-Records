<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
// Corrected the require path and now using the global $conn object.
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/audit_service.php';

// Handle form submissions from the modal
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'add_sale') {
        $customer_name = $_POST['customer_name'];
        $product_type = $_POST['product_type'];
        $quantity = $_POST['quantity'];
        $amount = $_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $sale_date = $_POST['sale_date']; // Capture the sale_date from the form
        $farm_id = 1; // Assuming a default farm_id

        // Added SaleDate to the INSERT statement
        $stmt = $conn->prepare("INSERT INTO SALES (CustomerName, ProductType, Quantity, Amount, PaymentMethod, SaleDate, FarmID) VALUES (?, ?, ?, ?, ?, ?, ?)");
        // Updated bind_param to include the date as a string ('s')
        $stmt->bind_param("ssssdsi", $customer_name, $product_type, $quantity, $amount, $payment_method, $sale_date, $farm_id);
        if ($stmt->execute()) {
            log_audit($_SESSION['user_id'], "Recorded a new sale for customer: {$customer_name} with amount: {$amount}");
        }
        $stmt->close();

    } elseif ($_POST['action'] == 'add_expense') {
        $description = $_POST['description'];
        $category = $_POST['category'];
        $amount = $_POST['amount'];
        $date = date('Y-m-d');
        $farm_id = 1; // Assuming a default farm_id

        $stmt = $conn->prepare("INSERT INTO EXPENSE (Date, Category, Amount, Description, FarmID) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsi", $date, $category, $amount, $description, $farm_id);
        if ($stmt->execute()) {
            log_audit($_SESSION['user_id'], "Recorded a new expense under category: {$category} with amount: {$amount}");
        }
        $stmt->close();
    }
    // Redirect to prevent form resubmission
    header("Location: financialOverview.php?success=1");
    exit();
}

// Fetch financial data using the global $conn object
$total_sales = 0;
$total_expenses = 0;

// Fetch total sales
if ($sales_result = $conn->query("SELECT SUM(Amount) as total_sales FROM SALES")) {
    $total_sales = $sales_result->fetch_assoc()['total_sales'] ?? 0;
}

// Fetch total expenses
if ($expenses_result = $conn->query("SELECT SUM(Amount) as total_expenses FROM EXPENSE")) {
    $total_expenses = $expenses_result->fetch_assoc()['total_expenses'] ?? 0;
}

// Calculate net profit and profit margin
$net_profit = $total_sales - $total_expenses;
$profit_margin = ($total_sales > 0) ? ($net_profit / $total_sales) * 100 : 0;

// Fetch expense data grouped by category for the bar chart
$expense_categories = [];
$expense_amounts = [];
$expense_query = "SELECT Category, SUM(Amount) as total_amount FROM EXPENSE GROUP BY Category ORDER BY total_amount DESC";
if ($expense_chart_result = $conn->query($expense_query)) {
    while ($row = $expense_chart_result->fetch_assoc()) {
        $expense_categories[] = $row['Category'];
        $expense_amounts[] = $row['total_amount'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Financial Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: { 'sans': ['Inter', 'sans-serif'] },
            colors: {
              'poultrix-green': '#10B981',
              'poultrix-red': '#EF4444',
              'poultrix-sidebar': '#F0FDF4',
              'poultrix-content-bg': '#F9FAFB',
            }
          }
        }
      }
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
                    <div class="flex gap-2 flex-shrink-0">
                        <button id="exportReportBtn" class="text-sm font-semibold text-gray-700 bg-white dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700 border border-gray-300 px-4 py-2 rounded-lg hover:bg-gray-50">⬇ Export Report</button>
                        <button id="addTransactionBtn" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700">+ Add Transaction</button>
                    </div>
                </div>
                <nav class="flex gap-6 border-b border-gray-200">
                    <a href="financialOverview.php" class="pb-2 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Overview</a>
                    <a href="sales.php" class="pb-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Sales Records</a>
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
                        <p class="text-2xl font-bold text-purple-600 dark:text-gray-100"><?php echo number_format($profit_margin, 1); ?>%</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-5 gap-6">
                <div class="lg:col-span-2 bg-white dark:bg-gray-900 dark:border-gray-700 p-6 rounded-xl border border-gray-200 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4 dark:text-gray-100 mb-4">Sales vs. Expenses</h2>
                    <div class="h-64">
                        <canvas id="revenueDoughnutChart"></canvas>
                    </div>
                </div>
                <div class="lg:col-span-3 bg-white dark:bg-gray-900 dark:border-gray-700 p-6 rounded-xl border border-gray-200 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4 dark:text-gray-100 mb-4">Expenses by Category</h2>
                     <div class="h-64">
                        <canvas id="expenseBarChart"></canvas>
                    </div>
                </div>
            </div>

            </main>
    </div>
    
   <div id="transactionModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
    <div id="transactionModalPanel" class="bg-white dark:bg-gray-900 dark:border-gray-700 p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Add Transaction</h2>
            <button id="closeModalBtn" class="text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-300 text-3xl leading-none">&times;</button> 
        </div>

        <div class="border-b border-gray-200 dark:border-gray-700"> 
            <nav class="flex -mb-px">
               
                <button id="saleTab" class="py-3 px-4 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Record Sale</button>
                <button id="expenseTab" class="py-3 px-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 dark:hover:border-gray-500 text-sm">Record Expense</button>
            </nav>
        </div>

        
        <div id="saleForm" class="mt-6">
            <form action="financialOverview.php" method="POST" class="space-y-4 text-sm">
                <input type="hidden" name="action" value="add_sale">

                <div>
                    <label class="font-medium text-gray-700 dark:text-gray-300">Sale Date</label>
                    <input type="date" name="sale_date" value="<?php echo date('Y-m-d'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>

                <div>
                    <label class="font-medium text-gray-700 dark:text-gray-300">Customer Name</label>
                    <input type="text" name="customer_name" placeholder="e.g., John Doe" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="font-medium text-gray-700 dark:text-gray-300">Product Type</label>
                        <select name="product_type" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                            <option value="">Select product</option>
                            <option>Eggs</option>
                            <option>Broiler Chicken</option>
                            <option>Layer Hens</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-medium text-gray-700 dark:text-gray-300">Quantity</label>
                        <input type="text" name="quantity" placeholder="e.g., 1000 pieces" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="font-medium text-gray-700 dark:text-gray-300">Amount (₱)</label>
                        <input type="number" name="amount" placeholder="0.00" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                    </div>
                    <div>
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
                     
                     <button type="button" class="cancel-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                     <button type="submit" class="px-6 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Record Sale</button>
                </div>
            </form>
        </div>

       
        <div id="expenseForm" class="hidden mt-6">
            <form action="financialOverview.php" method="POST" class="space-y-4 text-sm">
                <input type="hidden" name="action" value="add_expense">
                 <div>
                   
                    <label class="font-medium text-gray-700 dark:text-gray-300">Expense Date</label> 
                    <input type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>
                <div>
                   
                    <label class="font-medium text-gray-700 dark:text-gray-300">Description</label>
                    <input type="text" name="description" placeholder="e.g., Purchase of 50kg layer feed" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                       
                        <label class="font-medium text-gray-700 dark:text-gray-300">Category</label>
                        <select name="category" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                            <option value="">Select category</option>
                            <option>Feed</option>
                            <option>Medicine</option>
                            <option>Utilities</option>
                            <option>Labor</option>
                            <option>Maintenance</option>
                            <option>Other</option>
                        </select>
                    </div>
                    <div>
                       
                        <label class="font-medium text-gray-700 dark:text-gray-300">Amount (₱)</label>
                        <input type="number" name="amount" placeholder="0.00" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4">
                     
                     <button type="button" class="cancel-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                     <button type="submit" class="px-6 py-2 rounded-lg bg-poultrix-red text-white font-semibold hover:bg-red-700">Record Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>
    <!-- Export Report Type Modal -->
    <div id="exportReportTypeModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white dark:bg-gray-900 dark:border-gray-700 rounded-2xl shadow-lg w-full max-w-sm p-6 relative transform scale-95">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Export Report</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Select the type of report to export.</p>
                </div>
                <button onclick="closeExportReportTypeModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
            </div>
            <div class="flex justify-around mt-6">
                <button onclick="openExportModal('sales')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Sales Report</span>
                </button>
                <button onclick="openExportModal('expenses')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m-4 4l-4-4m0 0l-4 4m4-4v12"></path></svg>
                    <span>Expenses Report</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Export Report Format Modal -->
    <div id="exportModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white dark:bg-gray-900 dark:border-gray-700 rounded-2xl shadow-lg w-full max-w-sm p-6 relative transform scale-95">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100 mb-4">Export Report</h2>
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
        let reportType = '';

        const modal = document.getElementById('transactionModal');
        const modalPanel = document.getElementById('transactionModalPanel');
        const addBtn = document.getElementById('addTransactionBtn');
        const closeBtn = document.getElementById('closeModalBtn');
        const cancelBtns = document.querySelectorAll('.cancel-btn');

        const saleTab = document.getElementById('saleTab');
        const expenseTab = document.getElementById('expenseTab');
        const saleForm = document.getElementById('saleForm');
        const expenseForm = document.getElementById('expenseForm');

        const openModal = () => {
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                modalPanel.classList.remove('opacity-0', 'scale-95');
            });
        };

        const closeModal = () => {
            modal.classList.add('opacity-0');
            modalPanel.classList.add('opacity-0', 'scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        };

        addBtn.addEventListener('click', openModal);
        closeBtn.addEventListener('click', closeModal);
        cancelBtns.forEach(btn => btn.addEventListener('click', closeModal));

        modal.addEventListener('click', function(event) {
            if (event.target === modal) closeModal();
        });

        saleTab.addEventListener('click', () => {
            saleForm.classList.remove('hidden');
            expenseForm.classList.add('hidden');
            saleTab.className = 'py-3 px-4 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm';
            expenseTab.className = 'py-3 px-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-sm';
        });

        expenseTab.addEventListener('click', () => {
            expenseForm.classList.remove('hidden');
            saleForm.classList.add('hidden');
            expenseTab.className = 'py-3 px-4 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm';
            saleTab.className = 'py-3 px-4 border-b-2 border-transparent text-gray-500 hover:text-gray-700 text-sm';
        });

        // Export Modals
        const exportReportTypeModal = document.getElementById('exportReportTypeModal');
        const exportModal = document.getElementById('exportModal');
        const exportReportBtn = document.getElementById('exportReportBtn');

        exportReportBtn.addEventListener('click', () => {
            exportReportTypeModal.classList.remove('hidden');
            setTimeout(() => {
                exportReportTypeModal.classList.remove('opacity-0');
                exportReportTypeModal.querySelector('.modal-content').classList.remove('scale-95');
            }, 10);
        });

        window.closeExportReportTypeModal = function() {
            exportReportTypeModal.classList.add('opacity-0');
            exportReportTypeModal.querySelector('.modal-content').classList.add('scale-95');
            setTimeout(() => {
                exportReportTypeModal.classList.add('hidden');
            }, 250);
        }

        window.openExportModal = function(type) {
            reportType = type;
            closeExportReportTypeModal();
            exportModal.classList.remove('hidden');
            setTimeout(() => {
                exportModal.classList.remove('opacity-0');
                exportModal.querySelector('.modal-content').classList.remove('scale-95');
            }, 300);
        }

        window.closeExportModal = function() {
            exportModal.classList.add('opacity-0');
            exportModal.querySelector('.modal-content').classList.add('scale-95');
            setTimeout(() => {
                exportModal.classList.add('hidden');
            }, 250);
        }

        window.exportReport = function(format) {
            window.location.href = `export.php?report=${reportType}&format=${format}`;
            closeExportModal();
        }
    });
    </script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Data from PHP
        const totalSales = <?php echo $total_sales; ?>;
        const totalExpenses = <?php echo $total_expenses; ?>;
        const expenseCategories = <?php echo json_encode($expense_categories); ?>;
        const expenseAmounts = <?php echo json_encode($expense_amounts); ?>;

        // 1. Sales vs. Expenses Doughnut Chart
        const doughnutCtx = document.getElementById('revenueDoughnutChart').getContext('2d');
        if (totalSales > 0 || totalExpenses > 0) {
            new Chart(doughnutCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Sales', 'Expenses'],
                    datasets: [{
                        data: [totalSales, totalExpenses],
                        backgroundColor: ['#10B981', '#EF4444'],
                        borderColor: ['#ffffff'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        }
                    },
                    cutout: '70%'
                }
            });
        }

        // 2. Expenses by Category Bar Chart
        const barCtx = document.getElementById('expenseBarChart').getContext('2d');
        if (expenseCategories.length > 0) {
            new Chart(barCtx, {
                type: 'bar',
                data: {
                    labels: expenseCategories,
                    datasets: [{
                        label: 'Amount (₱)',
                        data: expenseAmounts,
                        backgroundColor: 'rgba(16, 185, 129, 0.6)',
                        borderColor: '#10B981',
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {
                                display: true,
                                drawBorder: false
                            },
                            ticks: {
                                callback: function(value, index, values) {
                                    return '₱' + value.toLocaleString();
                                }
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
    });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>