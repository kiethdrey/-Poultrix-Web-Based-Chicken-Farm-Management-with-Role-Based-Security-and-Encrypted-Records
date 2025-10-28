<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

// --- FORM SUBMISSION HANDLING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle ADDING an expense
    if (isset($_POST['add_expense'])) {
        $stmt = $conn->prepare("INSERT INTO EXPENSE (Date, Category, Amount, Description, FarmID) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsi", $_POST['expense_date'], $_POST['category'], $_POST['amount'], $_POST['description'], $_POST['farm_id']);
        $stmt->execute();
        $stmt->close();
        header("Location: expenses.php?success=add");
        exit();
    }

    // Handle EDITING an expense
    if (isset($_POST['edit_expense'])) {
        $stmt = $conn->prepare("UPDATE EXPENSE SET Date = ?, Description = ?, Category = ?, Amount = ? WHERE ExpenseID = ?");
        $stmt->bind_param("sssdi", $_POST['date'], $_POST['description'], $_POST['category'], $_POST['amount'], $_POST['expense_id']);
        $stmt->execute();
        $stmt->close();
        header("Location: expenses.php?success=edit");
        exit();
    }

    // Handle DELETING (soft delete) an expense
    if (isset($_POST['delete_expense'])) {
        $stmt = $conn->prepare("UPDATE EXPENSE SET IsDeleted = TRUE WHERE ExpenseID = ?");
        $stmt->bind_param("i", $_POST['expense_id']);
        $stmt->execute();
        $stmt->close();
        header("Location: expenses.php?success=delete");
        exit();
    }
}

// --- DATA FETCHING ---
$total_sales = $total_expenses = 0;

// Fetch total sales
if ($sales_result = $conn->query("SELECT SUM(Amount) as total_sales FROM SALES")) {
    $total_sales = $sales_result->fetch_assoc()['total_sales'] ?? 0;
}

// Fetch total expenses (only non-deleted)
if ($expenses_result = $conn->query("SELECT SUM(Amount) as total_expenses FROM EXPENSE WHERE IsDeleted = FALSE")) {
    $total_expenses = $expenses_result->fetch_assoc()['total_expenses'] ?? 0;
}

$net_profit = $total_sales - $total_expenses;
$profit_margin = ($total_sales > 0) ? ($net_profit / $total_sales) * 100 : 0;

// Fetch expense records that are NOT soft-deleted
$expense_records_result = $conn->query("SELECT * FROM EXPENSE WHERE IsDeleted = FALSE ORDER BY Date DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Expense Records</title>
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
                        <button id="exportReportBtn" class="text-sm font-semibold text-gray-700 bg-white border border-gray-300 px-4 py-2 rounded-lg hover:bg-gray-50 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">⬇ Export Report</button>
                        <button id="addExpenseBtn" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700">+ Add Expense</button>
                    </div>
                </div>
                <nav class="flex gap-6 border-b border-gray-200 dark:border-gray-700">
                    <a href="financialOverview.php" class="pb-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Overview</a>
                    <a href="sales.php" class="pb-2 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Sales Records</a>
                    <a href="expenses.php" class="pb-2 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Expense Records</a>
                </nav>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-6">
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-green-100 rounded-full text-xl dark:bg-green-900/50 dark:text-green-300">📈</div>
                    <div><p class="text-sm text-gray-500 dark:text-gray-400">Total Sales</p><p class="text-2xl font-bold text-green-600">₱<?php echo number_format($total_sales, 2); ?></p></div>
                </div>
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-red-100 rounded-full text-xl dark:bg-red-900/50 dark:text-red-300">💸</div>
                    <div><p class="text-sm text-gray-500 dark:text-gray-400">Total Expenses</p><p class="text-2xl font-bold text-red-600">₱<?php echo number_format($total_expenses, 2); ?></p></div>
                </div>
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-blue-100 rounded-full text-xl dark:bg-blue-900/50 dark:text-blue-300">💰</div>
                    <div><p class="text-sm text-gray-500 dark:text-gray-400">Net Profit</p><p class="text-2xl font-bold text-blue-600">₱<?php echo number_format($net_profit, 2); ?></p></div>
                </div>
                <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-purple-100 rounded-full text-xl dark:bg-purple-900/50 dark:text-purple-300">📊</div>
                    <div><p class="text-sm text-gray-500 dark:text-gray-400">Profit Margin</p><p class="text-2xl font-bold text-purple-600"><?php echo number_format($profit_margin, 1); ?>%</p></div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 dark:border-gray-700 p-6 rounded-xl border border-gray-200 shadow-sm mt-6">
                <h3 class="font-semibold text-lg text-gray-800 dark:text-gray-100 mb-4">All Expense Records</h3>
                <div class="space-y-3">
                    <?php if ($expense_records_result && $expense_records_result->num_rows > 0): ?>
                        <?php while($row = $expense_records_result->fetch_assoc()): ?>
                            <div class="flex items-center p-3 rounded-lg border border-gray-200 dark:border-gray-800 dark:hover:bg-gray-800">
                                <div class="text-lg p-2 bg-red-50 rounded-lg mr-4 dark:bg-red-900/50 dark:text-red-300">💸</div>
                                <div class="flex-1">
                                    <p class="font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($row["Description"]); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($row["Date"])); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-red-600 dark:text-red-400">₱<?php echo number_format($row["Amount"], 2); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($row["Category"]); ?></p>
                                </div>
                                <div class="flex ml-4">
                                    <button class="edit-btn text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400"
                                        data-id="<?php echo $row['ExpenseID']; ?>"
                                        data-date="<?php echo $row['Date']; ?>"
                                        data-description="<?php echo htmlspecialchars($row['Description']); ?>"
                                        data-category="<?php echo $row['Category']; ?>"
                                        data-amount="<?php echo $row['Amount']; ?>">
                                        ✏️
                                    </button>
                                    <button class="delete-btn ml-2 text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400"
                                            data-id="<?php echo $row["ExpenseID"]; ?>"
                                            data-desc="<?php echo htmlspecialchars($row['Description']); ?>">
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class='text-center text-gray-500 p-4 dark:text-gray-400'>No expense records found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="addExpenseModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="addExpenseModalPanel" class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
            <div class="flex justify-between items-center mb-4"><h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Record New Expense</h2><button class="close-modal-btn text-gray-500 hover:text-gray-800 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button></div>
                 <form action="expenses.php" method="POST" class="space-y-4 text-sm mt-6">
                    <input type="hidden" name="farm_id" value="1"> <div class="grid grid-cols-2 gap-4">
                        <div><label class="font-medium text-gray-700 dark:text-gray-300">Date</label><input type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/></div>
                        <div><label class="font-medium text-gray-700 dark:text-gray-300">Category</label><select name="category" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required><option value="">Select category</option><option>Feed</option><option>Medicine</option><option>Utilities</option><option>Labor</option><option>Maintenance</option><option>Other</option></select></div>
                </div>
                    <div><label class="font-medium text-gray-700 dark:text-gray-300">Description</label><input type="text" name="description" placeholder="e.g., Purchase of 50kg layer feed" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/></div>
                    <div><label class="font-medium text-gray-700 dark:text-gray-300">Amount (₱)</label><input type="number" name="amount" placeholder="0.00" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/></div>
                    <div class="flex justify-end gap-3 pt-4"><button type="button" class="cancel-modal-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button><button type="submit" name="add_expense" class="px-6 py-2 rounded-lg bg-poultrix-red text-white font-semibold hover:bg-red-700">Record Expense</button></div>
                </form>
        </div>
    </div>

    <div id="editExpenseModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="editExpenseModalPanel" class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
            <div class="flex justify-between items-center mb-4"><h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Edit Expense</h2><button class="close-modal-btn text-gray-500 hover:text-gray-800 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button></div>
            <form id="editForm" action="expenses.php" method="POST" class="space-y-4 text-sm mt-6">
                <input type="hidden" name="expense_id" id="edit_expense_id">
                <div class="grid grid-cols-2 gap-4">
                    <div><label class="font-medium text-gray-700 dark:text-gray-300">Date</label><input type="date" name="date" id="edit_date" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required/></div>
                    <div><label class="font-medium text-gray-700 dark:text-gray-300">Category</label><select name="category" id="edit_category" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required><option value="">Select category</option><option>Feed</option><option>Medicine</option><option>Utilities</option><option>Labor</option><option>Maintenance</option><option>Other</option></select></div>
                </div>
                <div><label class="font-medium text-gray-700 dark:text-gray-300">Description</label><input type="text" name="description" id="edit_description" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/></div>
                <div><label class="font-medium text-gray-700 dark:text-gray-300">Amount (₱)</label><input type="number" name="amount" id="edit_amount" step="0.01" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required/></div>
                <div class="flex justify-end gap-3 pt-4"><button type="button" class="cancel-modal-btn px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button><button type="submit" name="edit_expense" class="px-6 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Update Expense</button></div>
            </form>
        </div>
    </div>

    <div id="deleteExpenseModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="deleteExpenseModalPanel" class="bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out">
            <div class="text-center"><h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Confirm Deletion</h2><p class="text-gray-500 mt-2 dark:text-gray-400">Are you sure you want to delete this expense?</p><p id="expenseToDelete" class="font-semibold text-gray-800 mt-1 dark:text-gray-200"></p>
                <form action="expenses.php" method="POST" class="mt-6">
                    <input type="hidden" name="expense_id" id="expense_id_to_delete">
                    <div class="flex justify-center gap-4"><button type="button" class="cancel-modal-btn px-6 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button><button type="submit" name="delete_expense" class="px-6 py-2 rounded-lg bg-poultrix-red text-white font-semibold hover:bg-red-700">Yes, Delete</button></div>
                </form>
            </div>
        </div>
    </div>

    <div id="exportModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white dark:bg-gray-800 rounded-2xl shadow-lg w-full max-w-sm p-6 relative transform scale-95">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Export Report</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Select the format for your report.</p>
                </div>
                <button onclick="closeExportModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <div class="flex justify-around mt-6">
                <button onclick="exportReport('csv')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green dark:text-gray-300 dark:hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                    <span>CSV</span>
                </button>
                <button onclick="exportReport('pdf')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green dark:text-gray-300 dark:hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>PDF</span>
                </button>
                <button onclick="exportReport('excel')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green dark:text-gray-300 dark:hover:text-poultrix-green">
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
                if (modalId === 'deleteExpenseModal') {
                    document.getElementById('expense_id_to_delete').value = triggerBtn.dataset.id;
                    document.getElementById('expenseToDelete').textContent = `"${triggerBtn.dataset.desc}"`;
                } else if (modalId === 'editExpenseModal') {
                    document.getElementById('edit_expense_id').value = triggerBtn.dataset.id;
                    document.getElementById('edit_date').value = triggerBtn.dataset.date;
                    document.getElementById('edit_description').value = triggerBtn.dataset.description;
                    document.getElementById('edit_category').value = triggerBtn.dataset.category;
                    document.getElementById('edit_amount').value = triggerBtn.dataset.amount;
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
        handleModal('addExpenseModal', '#addExpenseBtn');
        handleModal('editExpenseModal', '.edit-btn');
        handleModal('deleteExpenseModal', '.delete-btn');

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
            window.location.href = `../reports/export.php?report=Expenses&format=${format}`;
            closeExportModal();
        }
    });
    </script>
    <script src="/poultrix_rbac/assets/main_js/app.js"></script>
</body>
</html>