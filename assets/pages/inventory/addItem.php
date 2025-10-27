<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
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
        header("Location: stockOverview.php");
        exit();
    } else {
        $error = "Error: " . $stmt->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add New Inventory Item</title>

  <script src="https://cdn.tailwindcss.com"></script>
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
   <link rel="stylesheet" href="global.css" />
  <link rel="stylesheet" href="style.css" />

  <script>
      // Immediately check localStorage and apply dark mode if needed
      if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.classList.add('dark');
      } else {
          document.documentElement.classList.remove('dark');
      }
  </script>
  </head>

<body class="bg-gray-100 flex items-center justify-center h-screen dark:bg-gray-900">

  <div id="addItemModal" class="fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50">
 
    <div class="bg-white rounded-2xl shadow-lg w-full max-w-md p-6 relative dark:bg-gray-800">

      <div class="flex justify-between items-start mb-4">
        <div>
          <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Add New Inventory Item</h2>
          <p class="text-sm text-gray-500 dark:text-gray-400">Add a new item to your inventory management system.</p>
        </div>
        <a href="stockOverview.php" class="text-gray-400 hover:text-gray-600 text-xl font-bold dark:text-gray-500 dark:hover:text-gray-300">&times;</a>
      </div>

      <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <strong class="font-bold">Error!</strong>
            <span class="block sm:inline"><?php echo $error; ?></span>
        </div>
      <?php endif; ?>

      <form id="inventoryForm" class="space-y-4" method="POST" action="addItem.php">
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
          <a href="stockOverview.php"
                  class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</a>
          <button type="submit"
                  class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Add Item</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
