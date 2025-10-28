<?php
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2, 3]);

// Initialize variables for form input
$flockName = $birdCount = $ageWeeks = $breed = $healthStatus = '';
$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $flockName = trim($_POST['flock_name']);
    $birdCount = filter_input(INPUT_POST, 'bird_count', FILTER_VALIDATE_INT);
    $ageWeeks = filter_input(INPUT_POST, 'age_weeks', FILTER_VALIDATE_INT);
    $breed = trim($_POST['breed']);
    $healthStatus = trim($_POST['health_status']);
    $farmId = 1; // Assuming a default farm ID for now. In a real app, this would come from the logged-in user's session.

    // Validation
    if (empty($flockName)) {
        $errors[] = 'Flock name is required.';
    }
    if ($birdCount === false || $birdCount <= 0) {
        $errors[] = 'Bird count must be a positive number.';
    }
    if ($ageWeeks === false || $ageWeeks < 0) {
        $errors[] = 'Age must be a non-negative number.';
    }
    if (empty($breed)) {
        $errors[] = 'Breed is required.';
    }
    if (empty($healthStatus)) {
        $errors[] = 'Health status is required.';
    }

    // If no errors, insert into database
    if (empty($errors)) {
        // Calculate StartDate from age in weeks
        $startDate = date('m-y-d', strtotime("-$ageWeeks weeks"));

        $stmt = $conn->prepare("INSERT INTO FLOCK (FlockName, Breed, StartDate, Quantity, FarmID, HealthStatus) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssiis', $flockName, $breed, $startDate, $birdCount, $farmId, $healthStatus);

        if ($stmt->execute()) {
            // Redirect to flock overview page on success
            header('Location: flockDetails.php');
            exit;
        } else {
            $errors[] = 'Error adding flock: ' . $stmt->error;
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
  <title>Add New Flock</title>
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
<body class="bg-poultrix-gray flex dark:bg-gray-800">

<?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>

<div class="flex-1 flex flex-col h-screen">
    <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>

    <main class="flex-1 p-6">
        <div class="bg-white p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto dark:bg-gray-900 dark:border-gray-700">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Add New Flock</h2>
            <p class="text-gray-500 text-sm mb-6 dark:text-gray-400">Create a new flock for your poultry farm.</p>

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

            <form action="addFlock.php" method="POST" class="space-y-4">
                <div>
                    <label for="flock_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Flock Name</label>
                    <input type="text" id="flock_name" name="flock_name" placeholder="e.g., Flock D - Broilers" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($flockName); ?>" required>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="bird_count" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bird Count</label>
                        <input type="number" id="bird_count" name="bird_count" placeholder="500" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($birdCount); ?>" required>
                    </div>
                    <div>
                        <label for="age_weeks" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Age (weeks)</label>
                        <input type="number" id="age_weeks" name="age_weeks" placeholder="12" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($ageWeeks); ?>" required>
                    </div>
                </div>

                <div>
                    <label for="breed" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Breed</label>
                    <select id="breed" name="breed" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-200" required>
                        <option value="">Select breed</option>
                        <option <?php if ($breed === 'Rhode Island Red') echo 'selected'; ?>>Rhode Island Red</option>
                        <option <?php if ($breed === 'Leghorn') echo 'selected'; ?>>Leghorn</option>
                        <option <?php if ($breed === 'Cornish Cross') echo 'selected'; ?>>Cornish Cross</option>
                        <option <?php if ($breed === 'Sussex') echo 'selected'; ?>>Sussex</option>
                        <option <?php if ($breed === 'Plymouth Rock') echo 'selected'; ?>>Plymouth Rock</option>
                    </select>
                </div>

                <div>
                    <label for="health_status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Health Status</label>
                    <select id="health_status" name="health_status" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-200" required>
                        <option value="">Select status</option>
                        <option <?php if ($healthStatus === 'Excellent') echo 'selected'; ?>>Excellent</option>
                        <option <?php if ($healthStatus === 'Good') echo 'selected'; ?>>Good</option>
                        <option <?php if ($healthStatus === 'Fair') echo 'selected'; ?>>Fair</option>
                        <option <?php if ($healthStatus === 'Poor') echo 'selected'; ?>>Poor</option>
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-4">
                    <button type="button" onclick="window.location.href='flockDetails.php'" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500 dark:border-gray-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Add Flock</button>
                </div>
            </form>
        </div>
    </main>
</div>

</body>
</html>