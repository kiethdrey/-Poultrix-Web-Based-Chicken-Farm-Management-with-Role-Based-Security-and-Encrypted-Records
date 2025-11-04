<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/audit_service.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

// Handle Add Item form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_item'])) {
    $item_name = $_POST['item_name'];
    $category = $_POST['category'];
    $unit = $_POST['unit'];
    $quantity = $_POST['quantity'];
    $min_stock = $_POST['min_stock'];
    $max_stock = $_POST['max_stock'];
    $supplier = $_POST['supplier'];
    $status = 'Good'; // Default status

    $stmt = $conn->prepare("INSERT INTO INVENTORY (ItemName, Category, Unit, Quantity, MinStock, MaxStock, Supplier, Status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdidiss", $item_name, $category, $unit, $quantity, $min_stock, $max_stock, $supplier, $status);

    if ($stmt->execute()) {
        log_audit($_SESSION['user_id'], "Added new inventory item: {$item_name} with initial quantity of {$quantity}");
        header("Location: stockTransactions.php");
        exit();
    } else {
        $error = "Error: " . $stmt->error;
    }
}

// Fetch inventory summary data
$inventory_query = "SELECT * FROM INVENTORY";
$inventory_result = $conn->query($inventory_query);

$inventory_items = [];
if ($inventory_result && $inventory_result->num_rows > 0) {
    while ($row = $inventory_result->fetch_assoc()) {
        $inventory_items[] = $row;
    }
}

$total_items = count($inventory_items);
$good_stock = 0;
$low_stock = 0;
$critical_stock = 0;

foreach ($inventory_items as $item) {
    $quantity = $item['Quantity'];
    $min_stock = $item['MinStock'];
    
    if ($quantity <= $min_stock * 0.5) { // Critical if <= 50% of min
        $critical_stock++;
    } elseif ($quantity <= $min_stock) { // Low if <= min
        $low_stock++;
    } else {
        $good_stock++;
    }
}

// Fetch transaction data
$transactions_query = "SELECT it.*, i.ItemName, i.Unit FROM INVENTORY_TRANSACTIONS it JOIN INVENTORY i ON it.item_id = i.InventoryID ORDER BY it.transaction_date DESC";
$transactions_result = $conn->query($transactions_query);

$transactions = [];
if ($transactions_result && $transactions_result->num_rows > 0) {
    while ($row = $transactions_result->fetch_assoc()) {
        $transactions[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Stock Transactions</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: { 'sans': ['Inter', 'sans-serif'] },
            colors: {
              'poultrix-green': '#10B981',
              'poultrix-sidebar': '#F0FDF4',
              'poultrix-content-bg': '#F9FAFB',
              'transaction-used': '#FEE2E2', // red-100
              'transaction-restocked': '#D1FAE5', // green-100
              'text-used': '#EF4444', // red-500
              'text-restocked': '#10B988', // emerald-500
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

            <div class="flex justify-between items-start mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Inventory Management</h1>
                    <p class="text-gray-500 mt-1 dark:text-gray-400">Monitor stock levels and manage farm supplies</p>
                </div>
                <button onclick="openAddItemModal()" class="flex items-center gap-2 text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <span>+</span>
                    <span>Add New Item</span>
                </button>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700">
                    <div class="p-3 bg-gray-100 rounded-full text-xl dark:bg-gray-700 dark:text-gray-300">📦</div>
                    <div><h3 class="text-sm text-gray-500 font-medium dark:text-gray-400">Total Items</h3><p class="text-2xl font-bold text-gray-900 dark:text-gray-100"><?php echo $total_items; ?></p></div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700">
                    <div class="p-3 bg-green-100 rounded-full text-xl dark:bg-gray-700 dark:text-gray-300">📈</div>
                    <div><h3 class="text-sm text-gray-500 font-medium dark:text-gray-400">Good Stock</h3><p class="text-2xl font-bold text-green-600"><?php echo $good_stock; ?></p></div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700">
                    <div class="p-3 bg-yellow-100 rounded-full text-xl dark:bg-gray-700 dark:text-gray-300">📉</div>
                    <div><h3 class="text-sm text-gray-500 font-medium dark:text-gray-400">Low Stock</h3><p class="text-2xl font-bold text-yellow-600"><?php echo $low_stock; ?></p></div>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700">
                    <div class="p-3 bg-red-100 rounded-full text-xl dark:bg-gray-700 dark:text-gray-300">⚠️</div>
                    <div><h3 class="text-sm text-gray-500 font-medium dark:text-gray-400">Critical</h3><p class="text-2xl font-bold text-red-600"><?php echo $critical_stock; ?></p></div>
                </div>
            </div>

            <div class="mt-8 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="stockOverview.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Current Stock</a>
                    <a href="stockTransactions.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Stock Transactions</a>
                    <a href="stockAlerts.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Stock Alerts</a>
                </nav>
            </div>

            <div class="mt-6 space-y-3">
                <?php foreach ($transactions as $transaction): ?>
                <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex justify-between items-center dark:bg-gray-900 dark:border-gray-700">
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($transaction['ItemName']); ?></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('m-y-d', strtotime($transaction['transaction_date'])); ?></p>
                    </div>
                    <div class="flex items-center gap-6 text-sm text-right">
                        <?php if ($transaction['transaction_type'] == 'in'): ?>
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-transaction-restocked text-text-restocked w-20 text-center dark:bg-green-900/50 dark:text-green-300">Restocked</span>
                            <span class="font-bold text-text-restocked w-24 dark:text-green-40">+<?php echo htmlspecialchars($transaction['quantity']); ?> <?php echo htmlspecialchars($transaction['Unit']); ?></span>
                        <?php else: ?>
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-transaction-used text-text-used w-20 text-center dark:bg-red-900/50 dark:text-red-300">Used</span>
                            <span class="font-bold text-text-used w-24 dark:text-red-400">-<?php echo htmlspecialchars($transaction['quantity']); ?> <?php echo htmlspecialchars($transaction['Unit']); ?></span>
                        <?php endif; ?>
                        <div class="text-gray-500 w-32 dark:text-gray-400">Notes: <span class="font-bold text-gray-800 dark:text-gray-200"><?php echo htmlspecialchars($transaction['notes']); ?></span></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </main>
    </div>

    <!-- Add Item Modal -->
    <div id="addItemModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white rounded-2xl shadow-lg w-full max-w-md p-6 relative transform scale-95 dark:bg-gray-800">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Add New Inventory Item</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Add a new item to your inventory management system.</p>
                </div>
                <button onclick="closeAddItemModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <form id="inventoryForm" class="space-y-4" method="POST" action="stockTransactions.php">
                <input type="hidden" name="add_item" value="1">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Item Name <span class="text-red-500">*</span></label>
                    <input type="text" required placeholder="Enter item name" name="item_name"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Category <span class="text-red-500">*</span></label>
                        <select required name="category"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                            <option value="">Select category</option>
                            <option value="Feed">Feed</option>
                            <option value="Medicine">Medicine</option>
                            <option value="Supplements">Supplements</option>
                            <option value="Cleaning">Cleaning</option>
                            <option value="Equipment">Equipment</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Unit <span class="text-red-500">*</span></label>
                        <input type="text" required placeholder="kg, liters, units..." name="unit"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Current Stock <span class="text-red-500">*</span></label>
                        <input type="number" required min="0" value="0" name="quantity"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Min Threshold</label>
                        <input type="number" min="0" value="0" name="min_stock"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Max Capacity</label>
                        <input type="number" min="0" value="0" name="max_stock"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Cost per Unit</label>
                        <input type="number" step="0.01" min="0" value="0.00"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Supplier</label>
                        <input type="text" placeholder="Supplier name" name="supplier"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" onclick="closeAddItemModal()"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Add Item</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
    <script>
        const addItemModal = document.getElementById('addItemModal');
        const addItemModalContent = addItemModal.querySelector('.modal-content');

        function openAddItemModal() {
            addItemModal.classList.remove('hidden');
            setTimeout(() => {
                addItemModal.classList.remove('opacity-0');
                addItemModalContent.classList.remove('scale-95');
            }, 10);
        }

        function closeAddItemModal() {
            addItemModal.classList.add('opacity-0');
            addItemModalContent.classList.add('scale-95');
            setTimeout(() => {
                addItemModal.classList.add('hidden');
            }, 250);
        }
    </script>
</body>
</html>