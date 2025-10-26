<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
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

$stock_percent = ($item['Quantity'] / $item['MaxStock']) * 100;

$status_badge_class = 'bg-green-100 text-green-800';
$status_text = '✓ Normal';

if ($item['Quantity'] <= $item['MinStock'] * 0.5) {
    $status_badge_class = 'bg-red-100 text-red-800';
    $status_text = '❗ Critical';
} elseif ($item['Quantity'] <= $item['MinStock']) {
    $status_badge_class = 'bg-yellow-100 text-yellow-800';
    $status_text = '⚠ Low';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Inventory Item Details</title>

  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">

  <div id="itemDetailsModal" class="fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50">
  
    <div class="bg-white rounded-2xl shadow-lg w-full max-w-lg p-6 relative">

      <div class="flex justify-between items-start mb-4">
        <div>
          <h2 class="text-xl font-semibold text-gray-800"><?php echo htmlspecialchars($item['ItemName']); ?></h2>
          <p class="text-sm text-gray-500">Detailed information about this inventory item.</p>
        </div>
        <a href="stockOverview.php" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</a>
      </div>

      <div class="grid grid-cols-2 gap-4 text-sm mb-4">
        <div>
          <p class="text-gray-500 font-medium">Category</p>
          <p class="text-gray-800"><?php echo htmlspecialchars($item['Category']); ?></p>
        </div>
        <div>
          <p class="text-gray-500 font-medium">Supplier</p>
          <p class="text-gray-800"><?php echo htmlspecialchars($item['Supplier']); ?></p>
        </div>

        <div>
          <p class="text-gray-500 font-medium">Current Stock</p>
          <p class="text-gray-800 font-semibold"><?php echo htmlspecialchars($item['Quantity']); ?> <?php echo htmlspecialchars($item['Unit']); ?></p>
        </div>
        <div>
          <p class="text-gray-500 font-medium">Min Threshold</p>
          <p class="text-gray-800"><?php echo htmlspecialchars($item['MinStock']); ?> <?php echo htmlspecialchars($item['Unit']); ?></p>
        </div>

        <div>
          <p class="text-gray-500 font-medium">Max Capacity</p>
          <p class="text-gray-800"><?php echo htmlspecialchars($item['MaxStock']); ?> <?php echo htmlspecialchars($item['Unit']); ?></p>
        </div>
        <div>
          <p class="text-gray-500 font-medium">Cost per Unit</p>
          <p class="text-gray-800">$0.00</p> {{-- Cost per unit not in DB --}}
        </div>

        <div>
          <p class="text-gray-500 font-medium">Last Updated</p>
          <p class="text-gray-800"><?php echo date('M d, Y', strtotime($item['UpdatedAt'])); ?></p>
        </div>
      </div>

      <div class="mb-4">
        <p class="text-gray-500 font-medium">Status</p>
        <span id="statusBadge" class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md <?php echo $status_badge_class; ?>">
          <?php echo $status_text; ?>
        </span>
      </div>

      <div>
        <p class="text-gray-500 font-medium mb-1">Stock Level</p>
        <div class="relative w-full h-3 bg-gray-200 rounded-full">
          <div id="stockBar" class="absolute top-0 left-0 h-3 <?php echo strpos($status_badge_class, 'red') ? 'bg-red-500' : (strpos($status_badge_class, 'yellow') ? 'bg-yellow-500' : 'bg-green-500'); ?> rounded-full" style="width: <?php echo $stock_percent; ?>%;"></div>
        </div>
        <div class="flex justify-between text-xs text-gray-500 mt-1">
          <span>0</span>
          <span><?php echo htmlspecialchars($item['MaxStock']); ?> <?php echo htmlspecialchars($item['Unit']); ?></span>
        </div>
      </div>

      <div class="flex justify-end mt-6">
        <a href="stockOverview.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">Close</a>
      </div>

    </div>
  </div>

</body>
</html>
