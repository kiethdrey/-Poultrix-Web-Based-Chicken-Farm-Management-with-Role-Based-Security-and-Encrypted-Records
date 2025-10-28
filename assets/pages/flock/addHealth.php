<?php
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2, 3]);

// Initialize variables
$flock_id = isset($_GET['flock_id']) ? (int)$_GET['flock_id'] : '';$record_date = date('m-y-d');
$record_type = '';
$medication = '';
$notes = '';
$errors = [];
$flocks = [];

// Fetch all flocks for the dropdown
$flock_result = $conn->query("SELECT FlockID, FlockName FROM FLOCK WHERE IsActive = TRUE ORDER BY FlockName");
if ($flock_result) {
    while ($row = $flock_result->fetch_assoc()) {
        $flocks[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $flock_id = filter_input(INPUT_POST, 'flock_id', FILTER_VALIDATE_INT);
    $record_date = trim($_POST['record_date']);
    $record_type = trim($_POST['record_type']);
    $medication = trim($_POST['medication']);
    $notes = trim($_POST['notes']);

    // Validation
    if (empty($flock_id)) {
        $errors[] = 'Flock is required.';
    }
    if (empty($record_date)) {
        $errors[] = 'Date is required.';
    }
    if (empty($record_type)) {
        $errors[] = 'Record type is required.';
    }
    if (empty($medication) && empty($notes)) {
        $errors[] = 'At least one of Medication or Notes must be provided.';
    }

    // If no errors, insert into database
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO FLOCK_RECORD (FlockID, `Date`, RecordType, Medication, Notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('issss', $flock_id, $record_date, $record_type, $medication, $notes);

        if ($stmt->execute()) {
            // Redirect to health records page on success
            header('Location: healthRecords.php?flock_id=' . $flock_id);
            exit;
        } else {
            $errors[] = 'Error adding health record: ' . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Health Record</title>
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
            'poultrix-red': '#EF4444',
            'poultrix-gray': '#F9FAFB'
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

<body class="bg-poultrix-gray flex dark:bg-gray-800 dark:text-gray-200">

<?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>

<div class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
    <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>

    <main class="flex-1 p-6 overflow-y-auto">
        <div class="bg-white p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto dark:bg-gray-900 dark:border-gray-700">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Add Health Record</h2>
            <p class="text-gray-500 text-sm mb-6 dark:text-gray-400">Record health treatments and veterinary activities.</p>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <ul class="mt-2 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="addHealth.php" method="POST" class="space-y-5">
                <div>
                    <label for="flock_id" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Flock</label>
                    <select id="flock_id" name="flock_id" class="w-full border border-gray-300 rounded-lg p-2.5 bg-poultrix-gray focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                        <option value="">Select flock</option>
                        <?php foreach ($flocks as $f): ?>
                            <option value="<?php echo $f['FlockID']; ?>" <?php if ($f['FlockID'] == $flock_id) echo 'selected'; ?>><?php echo htmlspecialchars($f['FlockName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="record_date" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Date</label>
                    <input type="date" id="record_date" name="record_date" class="w-full border border-gray-300 rounded-lg p-2.5 bg-poultrix-gray focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="<?php echo htmlspecialchars($record_date); ?>" required>
                </div>

                <div>
                    <label for="record_type" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Type</label>
                    <select id="record_type" name="record_type" class="w-full border border-gray-300 rounded-lg p-2.5 bg-poultrix-gray focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                        <option value="">Select type</option>
                        <option <?php if ($record_type === 'Vaccination') echo 'selected'; ?>>Vaccination</option>
                        <option <?php if ($record_type === 'Treatment') echo 'selected'; ?>>Treatment</option>
                        <option <?php if ($record_type === 'Health Check') echo 'selected'; ?>>Health Check</option>
                        <option <?php if ($record_type === 'Medication') echo 'selected'; ?>>Medication</option>
                    </select>
                </div>

                <div>
                    <label for="medication" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Medication</label>
                    <input type="text" id="medication" name="medication" placeholder="e.g., Newcastle Disease Vaccine" class="w-full border border-gray-300 rounded-lg p-2.5 bg-poultrix-gray focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($medication); ?>">
                </div>

                <div>
                    <label for="notes" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Notes</label>
                    <textarea id="notes" name="notes" placeholder="Administered to all birds in the flock..." class="w-full border border-gray-300 rounded-lg p-2.5 bg-poultrix-gray focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 h-24 resize-none dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400"><?php echo htmlspecialchars($notes); ?></textarea>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="window.location.href = 'healthRecords.php'" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-500 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500 dark:border-gray-600">Cancel</button>
                    <button type="submit" class="px-6 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Add Record</button>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>
