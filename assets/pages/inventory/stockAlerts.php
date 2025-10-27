<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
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
        header("Location: stockAlerts.php");
        exit();
    } else {
        $error = "Error: " . $stmt->error;
    }
}

// Handle Update Stock form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_stock'])) {
    $item_id = $_POST['item_id'];
    $operation = $_POST['operation'];
    $quantity = $_POST['quantity'];
    $notes = $_POST['notes'];

    // Fetch current quantity
    $stmt = $conn->prepare("SELECT Quantity FROM INVENTORY WHERE InventoryID = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $current_quantity = $item['Quantity'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update inventory quantity
        $new_quantity = $current_quantity;
        if ($operation == 'add') {
            $new_quantity += $quantity;
            $transaction_type = 'in';
        } else {
            $new_quantity -= $quantity;
            $transaction_type = 'out';
        }

        $update_stmt = $conn->prepare("UPDATE INVENTORY SET Quantity = ? WHERE InventoryID = ?");
        $update_stmt->bind_param("di", $new_quantity, $item_id);
        $update_stmt->execute();

        // Log the transaction
        $trans_stmt = $conn->prepare("INSERT INTO inventory_transactions (item_id, transaction_type, quantity, notes) VALUES (?, ?, ?, ?)");
        $trans_stmt->bind_param("isds", $item_id, $transaction_type, $quantity, $notes);
        $trans_stmt->execute();

        // Commit transaction
        $conn->commit();

        header("Location: stockAlerts.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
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

$alert_items = [];

foreach ($inventory_items as $item) {
    $quantity = $item['Quantity'];
    $min_stock = $item['MinStock'];
    
    if ($quantity <= $min_stock * 0.5) { // Critical if <= 50% of min
        $critical_stock++;
        $item['alert_type'] = 'Critical';
        $alert_items[] = $item;
    } elseif ($quantity <= $min_stock) { // Low if <= min
        $low_stock++;
        $item['alert_type'] = 'Low';
        $alert_items[] = $item;
    } else {
        $good_stock++;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Stock Alerts</title>

    <script src="https://cdn.tailwindcss.com"></script>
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
              'status-low': '#F59E0B',  // amber-500
              'status-critical': '#EF4444', // red-500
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
                    <a href="stockTransactions.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Stock Transactions</a>
                    <a href="stockAlerts.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Stock Alerts</a>
                </nav>
            </div>
        
            <div class="mt-6 space-y-4">
                <?php foreach ($alert_items as $item): ?>
                <div class="bg-white p-4 rounded-xl border <?php echo $item['alert_type'] == 'Low' ? 'border-status-low' : 'border-status-critical'; ?> shadow-sm flex justify-between items-center dark:bg-gray-900 dark:border-gray-700 dark:<?php echo $item['alert_type'] == 'Low' ? 'border-yellow-600' : 'border-red-600'; ?>">
                    <div class="flex items-center gap-4">
                        <span class="text-2xl p-2 <?php echo $item['alert_type'] == 'Low' ? 'bg-yellow-100 text-status-low dark:bg-yellow-900/50 dark:text-yellow-300' : 'bg-red-100 text-status-critical dark:bg-red-900/50 dark:text-red-300'; ?> rounded-lg">
                            <?php echo $item['alert_type'] == 'Low' ? '⚠️' : '❗'; ?>
                        </span>
                        <div>
                            <p class="font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($item['ItemName']); ?> - <?php echo $item['alert_type']; ?> Stock</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Current: <?php echo htmlspecialchars($item['Quantity']); ?> <?php echo htmlspecialchars($item['Unit']); ?> | Minimum: <?php echo htmlspecialchars($item['MinStock']); ?> <?php echo htmlspecialchars($item['Unit']); ?></p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <button onclick="openItemDetailsModal(<?php echo htmlspecialchars(json_encode($item)); ?>)" class="px-3 py-1 text-sm font-medium border border-gray-300 rounded-lg hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">View Details</button>
                        <button onclick="openUpdateStockModal(<?php echo htmlspecialchars(json_encode($item)); ?>)" class="px-3 py-1 text-sm font-medium text-white bg-poultrix-green rounded-lg hover:bg-green-700">Restock</button>
                    </div>
                </div>
                <?php endforeach; ?>
                 <?php if (empty($alert_items)): ?>
                    <p class="text-center text-gray-500 py-6 dark:text-gray-400">No stock alerts currently.</p>
                 <?php endif; ?>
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

   <!-- Update Stock Modal -->
    <div id="updateStockModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white rounded-2xl shadow-lg w-full max-w-md p-6 relative transform scale-95 dark:bg-gray-800">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Update Stock - <span id="updateItemName"></span></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Add or remove stock for this inventory item.</p>
                </div>
                <button onclick="closeUpdateStockModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <form id="updateStockForm" class="space-y-4" method="POST" action="stockOverview.php">
                <input type="hidden" name="update_stock" value="1">
                <input type="hidden" name="item_id" id="updateItemId">
                <p class="text-gray-700 text-sm font-medium dark:text-gray-300">Current Stock: <span class="font-semibold" id="updateCurrentStock"></span></p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Operation</label>
                    <select required name="operation"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                        <option value="add">Add Stock (Restock)</option>
                        <option value="remove">Remove Stock (Used)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Quantity</label>
                    <input type="number" required min="1" placeholder="Enter quantity" name="quantity"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Notes (Optional)</label>
                    <textarea placeholder="Reason for stock change" name="notes"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400"></textarea>
                </div>
                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" onclick="closeUpdateStockModal()"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Update Stock</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Item Details Modal -->
    <div id="itemDetailsModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white rounded-2xl shadow-lg w-full max-w-lg p-6 relative transform scale-95 dark:bg-gray-800">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100" id="detailsItemName"></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Detailed information about this inventory item.</p>
                </div>
                <button onclick="closeItemDetailsModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <div class="grid grid-cols-2 gap-4 text-sm mb-4">
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Category</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsCategory "></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Supplier</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsSupplier"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Current Stock</p>
                    <p class="text-gray-800 font-semibold dark:text-gray-200" id="detailsCurrentStock"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Min Threshold</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsMinStock"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Max Capacity</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsMaxStock"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Last Updated</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsLastUpdated"></p>
                </div>
            </div>
            <div class="mb-4">
                <p class="text-gray-500 font-medium dark:text-gray-400">Status</p>
                <span id="detailsStatusBadge" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md"></span>
            </div>
            <div>
                <p class="text-gray-500 font-medium mb-1 dark:text-gray-400">Stock Level</p>
                <div class="relative w-full h-3 bg-gray-200 rounded-full dark:bg-gray-700">
                    <div id="detailsStockBar" class="absolute top-0 left-0 h-3 rounded-full"></div>
                </div>
                <div class="flex justify-between text-xs text-gray-500 mt-1 dark:text-gray-400">
                    <span>0</span>
                    <span id="detailsMaxStockLabel"></span>
                </div>
            </div>
            <div class="flex justify-end mt-6">
                <button onclick="closeItemDetailsModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Close</button>
            </div>
        </div>
    </div>
    
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
<script>
    const addItemModal = document.getElementById('addItemModal');
    const addItemModalContent = addItemModal.querySelector('.modal-content');
    const updateStockModal = document.getElementById('updateStockModal');
    const updateStockModalContent = updateStockModal.querySelector('.modal-content');
    const itemDetailsModal = document.getElementById('itemDetailsModal');
    const itemDetailsModalContent = itemDetailsModal.querySelector('.modal-content');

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

    function openUpdateStockModal(item) {
        document.getElementById('updateItemName').textContent = item.ItemName;
        document.getElementById('updateCurrentStock').textContent = item.Quantity + ' ' + item.Unit;
        document.getElementById('updateItemId').value = item.InventoryID;
        updateStockModal.classList.remove('hidden');
        setTimeout(() => {
            updateStockModal.classList.remove('opacity-0');
            updateStockModalContent.classList.remove('scale-95');
        }, 10);
    }

    function closeUpdateStockModal() {
        updateStockModal.classList.add('opacity-0');
        updateStockModalContent.classList.add('scale-95');
        setTimeout(() => {
            updateStockModal.classList.add('hidden');
        }, 250);
    }

    const itemDetailsModal = document.getElementById('itemDetailsModal');
    const itemDetailsModalContent = itemDetailsModal.querySelector('.modal-content');

    function openItemDetailsModal(item) {
        document.getElementById('detailsItemName').textContent = item.ItemName;
        document.getElementById('detailsCategory').textContent = item.Category;
        document.getElementById('detailsSupplier').textContent = item.Supplier;
        document.getElementById('detailsCurrentStock').textContent = item.Quantity + ' ' + item.Unit;
        document.getElementById('detailsMinStock').textContent = item.MinStock + ' ' + item.Unit;
        document.getElementById('detailsMaxStock').textContent = item.MaxStock + ' ' + item.Unit;
        document.getElementById('detailsLastUpdated').textContent = new Date(item.UpdatedAt).toLocaleDateString();
        
        const statusBadge = document.getElementById('detailsStatusBadge');
        let statusText = 'Unknown'; // Determine status text based on alert_type or calculate again
        if(item.alert_type === 'Critical') { statusText = 'Critical'; }
        else if(item.alert_type === 'Low') { statusText = 'Low'; }
        else { statusText = 'Good'; } // Assume good if not in alerts
        statusBadge.textContent = statusText;
        statusBadge.className = 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-md ' + getStatusClass(statusText); // Use getStatusClass

        const stockBar = document.getElementById('detailsStockBar');
        const stockPercent = (item.MaxStock > 0 ? (item.Quantity / item.MaxStock) * 100 : 0); // Avoid division by zero
        stockBar.style.width = stockPercent + '%';
         // Set bar color based on status
        if (statusText === 'Critical') { stockBar.className = 'absolute top-0 left-0 h-3 rounded-full bg-red-500'; }
        else if (statusText === 'Low') { stockBar.className = 'absolute top-0 left-0 h-3 rounded-full bg-yellow-500'; }
        else { stockBar.className = 'absolute top-0 left-0 h-3 rounded-full bg-green-500'; }


        document.getElementById('detailsMaxStockLabel').textContent = item.MaxStock + ' ' + item.Unit;

        itemDetailsModal.classList.remove('hidden');
        setTimeout(() => {
            itemDetailsModal.classList.remove('opacity-0');
            itemDetailsModalContent.classList.remove('scale-95');
        }, 10);
    }

    function closeItemDetailsModal() {
        itemDetailsModal.classList.add('opacity-0');
        itemDetailsModalContent.classList.add('scale-95');
        setTimeout(() => {
            itemDetailsModal.classList.add('hidden');
        }, 250);
    }

    function getStatusClass(status) {
        switch (status) {
            case 'Good':
                return 'bg-green-100 text-status-good dark:bg-green-900/50 dark:text-green-300';
            case 'Low':
                return 'bg-yellow-100 text-status-low dark:bg-yellow-900/50 dark:text-yellow-300';
            case 'Critical':
                return 'bg-red-100 text-status-critical dark:bg-red-900/50 dark:text-red-300';
            default:
                return 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
        }
    }
</script>
</body>
</html>