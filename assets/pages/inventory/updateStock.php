<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/audit_service.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

$item_id = $_GET['id'] ?? null;

if (!$item_id) {
    die("Item ID is required.");
}

// Fetch item details
$stmt = $conn->prepare("SELECT * FROM INVENTORY WHERE InventoryID = ?");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();

if (!$item) {
    die("Item not found.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $operation = $_POST['operation'];
    $quantity = $_POST['quantity'];
    $notes = $_POST['notes'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Update inventory quantity
        $new_quantity = $item['Quantity'];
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
        log_audit($_SESSION['user_id'], "Updated stock for item ID {$item_id}: {$operation} {$quantity}. Notes: {$notes}");

        header("Location: stockOverview.php");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Update Stock</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link href="tailwind-responsive.css" rel="stylesheet">
  <script>
      tailwind.config = {
          darkMode: 'class'
          theme: {
              extend: {
                  fontFamily: { 'sans': ['Inter', 'sans-serif'] },
                  colors: { 
                    'poultrix-green': '#10B981',
                    'poultrix-sidebar': '#F0FDF4',
                    'poultrix-content-bg': '#F9FAFB',
                    'status-good': '#10B981', // green-500
                    'status-low': '#F59E0B',  // amber-500
                    'status-critical': '#EF4444', // red-500,
                        }
              }
          }
      }
  </script>

  <script>
      if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.classList.add('dark');
      } else {
          document.documentElement.classList.remove('dark');
      }
  </script>
  </head>

<body class="bg-gray-100 flex items-center justify-center h-screen dark:bg-gray-900">

  <div id="updateStockModal" class="fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50">

    <div class="bg-white rounded-2xl shadow-lg w-full max-w-md p-6 relative dark:bg-gray-800">

      <div class="flex justify-between items-start mb-4">
        <div>
          <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Update Stock - <?php echo htmlspecialchars($item['ItemName']); ?></h2>
          <p class="text-sm text-gray-500 dark:text-gray-400">Add or remove stock for this inventory item.</p>
        </div>
        <a href="stockOverview.php" class="text-gray-400 hover:text-gray-600 text-xl font-bold dark:text-gray-500 dark:hover:text-gray-300">&times;</a>
      </div>

      <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <strong class="font-bold">Error!</strong>
            <span class="block sm:inline"><?php echo $error; ?></span>
        </div>
      <?php endif; ?>

      <form id="updateStockForm" class="space-y-4" method="POST" action="updateStock.php?id=<?php echo $item_id; ?>">
        <p class="text-gray-700 text-sm font-medium dark:text-gray-300">Current Stock: <span class="font-semibold dark:text-gray-100"><?php echo htmlspecialchars($item['Quantity']); ?> <?php echo htmlspecialchars($item['Unit']); ?></span></p>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Operation</label>
          <select id="operationSelect" required name="operation"
                  class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
            <option value="add">Add Stock (Restock)</option>
            <option value="remove">Remove Stock (Used)</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Quantity</label>
          <input type="number" id="quantityInput" required min="1" placeholder="Enter quantity" name="quantity"
                 class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Notes (Optional)</label>
          <textarea placeholder="Reason for stock change" name="notes"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400"></textarea>
        </div>

        <div class="flex justify-end gap-3 mt-5">
          <a href="stockOverview.php"
                  class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</a>
          <button type="submit"
                  class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Update Stock</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
