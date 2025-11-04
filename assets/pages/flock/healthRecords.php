<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/audit_service.php';
check_permission([1, 2, 3]);

require_once __DIR__ . '/../../../config.php';

// Initialize variables for the page and form
$flock_id_filter = isset($_GET['flock_id']) ? (int)$_GET['flock_id'] : 0;
$flocks = [];
$health_records = [];
$flock_name = 'All Flocks';
$errors = [];

// Form submission variables
$form_flock_id = '';
$record_date = date('Y-m-d');
$record_type = '';
$quantity = ''; // New variable
$cost = '';     // New variable
$condition = ''; // New variable
$medication = '';
$notes = '';

// Fetch all flocks for the dropdowns
$flock_result = $conn->query("SELECT FlockID, FlockName FROM FLOCK WHERE IsActive = TRUE ORDER BY FlockName");
if ($flock_result) {
    while ($row = $flock_result->fetch_assoc()) {
        $flocks[] = $row;
    }
}

// Handle form submission from the modal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $form_flock_id = filter_input(INPUT_POST, 'flock_id', FILTER_VALIDATE_INT);
    $record_date = trim($_POST['record_date']);
    $record_type = trim($_POST['record_type']);
    
    // --- New Input Handling ---
    $quantity_input = trim($_POST['quantity']);
    $cost_input = trim($_POST['cost']);
    $condition = trim($_POST['condition']);
    // Use null if empty, otherwise filter
    $quantity = $quantity_input === '' ? null : filter_var($quantity_input, FILTER_VALIDATE_INT);
    $cost = $cost_input === '' ? null : filter_var($cost_input, FILTER_VALIDATE_FLOAT);
    // --- End New Input Handling ---

    $medication = trim($_POST['medication']);
    $notes = trim($_POST['notes']);

    // Validation
    if (empty($form_flock_id)) $errors[] = 'Flock is required.';
    if (empty($record_date)) $errors[] = 'Date is required.';
    if (empty($record_type)) $errors[] = 'Record type is required.';
    // Adjust validation if needed based on new fields
    // if (empty($medication) && empty($notes)) $errors[] = 'At least one of Medication or Notes must be provided.';
    if ($quantity_input !== '' && $quantity === false) $errors[] = 'Quantity must be a valid number.';
    if ($cost_input !== '' && $cost === false) $errors[] = 'Cost must be a valid number.';


    // If no errors, insert into database
    if (empty($errors)) {
        // --- Updated SQL and bind_param ---
        $stmt = $conn->prepare("INSERT INTO FLOCK_RECORD (FlockID, `Date`, RecordType, Quantity, Cost, `Condition`, Medication, Notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        // Use 'iddsdsss' for integer, double, double, string, string, string
        $stmt->bind_param('issidsss', $form_flock_id, $record_date, $record_type, $quantity, $cost, $condition, $medication, $notes);
        // --- End Updated SQL ---

        if ($stmt->execute()) {
            log_audit($_SESSION['user_id'], "Added a new health record for flock ID {$form_flock_id}: {$record_type} - {$medication}");
            // Redirect to health records page on success
            header('Location: healthRecords.php?flock_id=' . ($flock_id_filter ?: $form_flock_id) . '&success=1'); // Stay on current filter or go to new record's flock
            exit;
        } else {
            $errors[] = 'Error adding health record: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Fetch health records for display
// Included Quantity, Cost, Condition in SELECT
$sql = "SELECT fr.RecordID, fr.Date, fr.RecordType, fr.Quantity, fr.Cost, fr.Condition, fr.Medication, fr.Notes, f.FlockName
        FROM FLOCK_RECORD fr
        JOIN FLOCK f ON fr.FlockID = f.FlockID
        WHERE fr.RecordType IN ('Vaccination', 'Medication', 'Health Check', 'Treatment', 'Routine Check', 'Initial Stock')"; // Consider if 'Mortality', 'Initial Stock' belong here

if ($flock_id_filter) {
    $sql .= " AND fr.FlockID = ? ORDER BY fr.Date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $flock_id_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Get selected flock name for the header
    $selected_flock_stmt = $conn->prepare("SELECT FlockName FROM FLOCK WHERE FlockID = ?");
    $selected_flock_stmt->bind_param('i', $flock_id_filter);
    $selected_flock_stmt->execute();
    $selected_flock_result = $selected_flock_stmt->get_result();
    if($selected_flock_result && $selected_flock_result->num_rows > 0){
        $flock_name = $selected_flock_result->fetch_assoc()['FlockName'];
    }
    $selected_flock_stmt->close();

} else {
    $sql .= " ORDER BY fr.Date DESC, f.FlockName ASC";
    $result = $conn->query($sql);
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $health_records[] = $row;
    }
}
if (isset($stmt)) {
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Health Records</title>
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
              'poultrix-red': '#EF4444',
              'poultrix-sidebar': '#F0FDF4',
              'poultrix-content-bg': '#F9FAFB',
            }
          }
        }
      }
    </script>
</head>
<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">
    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>

    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        <main class="flex-1 p-6 overflow-y-auto">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Flock Management</h1>
                    <p class="text-gray-500 mt-1 dark:text-gray-400">View and manage flock health records</p>
                </div>
            </div>

            <div class="border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="flockDetails.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Flock Overview</a>
                    <a href="dailyLogs.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Daily Logs</a>
                    <a href="healthRecords.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Health Records</a>
                </nav>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm mt-6 dark:bg-gray-900 dark:border-gray-700">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="font-semibold text-lg text-gray-800 xt-gray-100 dark:text-gray-100">Health Records for <?php echo htmlspecialchars($flock_name); ?></h3>
                        <form class="inline-block ml-4" method="GET" action="healthRecords.php">
                            <select name="flock_id" onchange="this.form.submit()" class="text-sm border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green py-1 px-2 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                <option value="0">All Flocks</option>
                                <?php foreach ($flocks as $f): ?>
                                    <option value="<?php echo $f['FlockID']; ?>" <?php if ($f['FlockID'] == $flock_id_filter) echo 'selected'; ?>><?php echo htmlspecialchars($f['FlockName']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <button id="addHealthRecordBtn" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700">+ Add Health Record</button>
                </div>
                <div class="space-y-3">
                    <?php if (empty($health_records)): ?>
                        <p class="text-gray-500 p-4 text-center dark:text-gray-400">No health records found for this selection.</p>
                    <?php else: ?>
                        <?php foreach ($health_records as $record):
                            // Combine relevant info for display, prioritizing medication/notes
                            $details = [];
                            if (!empty($record['Medication'])) $details[] = htmlspecialchars($record['Medication']);
                            if (!empty($record['Condition'])) $details[] = 'Condition: ' . htmlspecialchars($record['Condition']);
                            if (!empty($record['Quantity'])) $details[] = 'Qty: ' . htmlspecialchars($record['Quantity']);
                            if (!empty($record['Cost']) && $record['Cost'] > 0) $details[] = 'Cost: ₱' . number_format($record['Cost'], 2);
                            if (!empty($record['Notes'])) $details[] = 'Notes: ' . htmlspecialchars($record['Notes']);
                            
                            $display_details = !empty($details) ? implode(' | ', $details) : 'N/A';
                        ?>
                            <div class="flex items-center p-4 rounded-lg border border-gray-200 hover:bg-gray-50 transition-colors dark:border-gray-800 dark:hover:bg-gray-800">
                                <div class="text-lg p-2 bg-red-50 text-red-600 rounded-lg mr-4 dark:bg-red-900/50 dark:text-red-300">❤️</div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-gray-800 truncate dark:text-gray-100"><?php echo htmlspecialchars($record['RecordType']); ?></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($record['FlockName']); ?> • <?php echo date('M d, Y', strtotime($record['Date'])); ?></p>
                                    <p class="text-sm text-gray-700 mt-1 truncate dark:text-gray-300" title="<?php echo $display_details; ?>"><?php echo $display_details; ?></p>
                                </div>
                                </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="addHealthModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="addHealthModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800">
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Add Health Record</h2>
                <button id="closeModalBtn" class="text-gray-500 hover:text-gray-800 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <p class="text-gray-500 text-sm mb-6 dark:text-gray-400">Record health treatments and veterinary activities.</p>

            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative my-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <ul class="mt-2 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="healthRecords.php<?php echo $flock_id_filter ? '?flock_id='.$flock_id_filter : ''; ?>" method="POST" class="space-y-5 mt-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="flock_id" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Flock *</label>
                        <select id="flock_id" name="flock_id" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                            <option value="">Select flock</option>
                            <?php foreach ($flocks as $f): ?>
                                <option value="<?php echo $f['FlockID']; ?>" <?php if ($f['FlockID'] == $form_flock_id) echo 'selected'; ?>><?php echo htmlspecialchars($f['FlockName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="record_date" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Date *</label>
                        <input type="date" id="record_date" name="record_date" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="<?php echo htmlspecialchars($record_date); ?>" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="record_type" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Type *</label>
                        <select id="record_type" name="record_type" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                            <option value="">Select type</option>
                            <option <?php if ($record_type === 'Vaccination') echo 'selected'; ?>>Vaccination</option>
                            <option <?php if ($record_type === 'Treatment') echo 'selected'; ?>>Treatment</option>
                            <option <?php if ($record_type === 'Health Check') echo 'selected'; ?>>Health Check</option>
                            <option <?php if ($record_type === 'Medication') echo 'selected'; ?>>Medication</option>
                            <option <?php if ($record_type === 'Routine Check') echo 'selected'; ?>>Routine Check</option>
                            <option <?php if ($record_type === 'Initial Stock') echo 'selected'; ?>>Initial Stock</option>
                            <option <?php if ($record_type === 'Mortality') echo 'selected'; ?>>Mortality</option>
                        </select>
                    </div>
                    <div>
                        <label for="quantity" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Quantity</label>
                        <input type="number" id="quantity" name="quantity" placeholder="e.g., 500 (birds)" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($quantity); ?>">
                    </div>
                    <div>
                        <label for="cost" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Cost (₱)</label>
                        <input type="number" step="0.01" id="cost" name="cost" placeholder="e.g., 250.00" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($cost); ?>">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                     <div>
                        <label for="condition" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Condition</label>
                        <input type="text" id="condition" name="condition" placeholder="e.g., Healthy, Minor respiratory issues" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($condition); ?>">
                    </div>
                    <div>
                        <label for="medication" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Medication / Vaccine</label>
                        <input type="text" id="medication" name="medication" placeholder="e.g., Newcastle Disease Vaccine" class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($medication); ?>">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-semibold text-gray-900 mb-2 dark:text-gray-100">Notes</label>
                    <textarea id="notes" name="notes" placeholder="Administered to all birds in the flock..." class="w-full border border-gray-300 rounded-lg p-2.5 bg-gray-50 focus:ring-poultrix-green focus:border-poultrix-green text-gray-700 h-24 resize-none dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400"><?php echo htmlspecialchars($notes); ?></textarea>
                </div>
                
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" id="cancelModalBtn" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500 dark:border-gray-600">Cancel</button>
                    <button type="submit" class="px-6 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Add Record</button>
                </div>
            </form>
        </div>
    </div>

    <?php $conn->close(); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('addHealthModal');
            const modalPanel = document.getElementById('addHealthModalPanel');
            const addBtn = document.getElementById('addHealthRecordBtn');
            const closeModalBtn = document.getElementById('closeModalBtn');
            const cancelModalBtn = document.getElementById('cancelModalBtn');

            const openModal = () => {
                modal.classList.remove('hidden');
                requestAnimationFrame(() => { // Use rAF for smoother transition start
                    modal.classList.remove('opacity-0');
                    modalPanel.classList.remove('opacity-0', 'scale-95');
                });
            };

            const closeModal = () => {
                modal.classList.add('opacity-0');
                modalPanel.classList.add('opacity-0', 'scale-95');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300); // Match duration in CSS
            };

            if (addBtn) addBtn.addEventListener('click', openModal);
            if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
            if (cancelModalBtn) cancelModalBtn.addEventListener('click', closeModal);

            // Close modal if clicking outside the panel
            if (modal) {
                 modal.addEventListener('click', function(event) {
                    if (event.target === modal) {
                        closeModal();
                    }
                });
            }

            // Close modal on escape key
             document.addEventListener('keydown', function (event) {
                if (event.key === "Escape" && !modal.classList.contains('hidden')) {
                     closeModal();
                }
            });

            // If there were validation errors on POST, re-open the modal
            <?php if (!empty($errors)): ?>
                openModal();
            <?php endif; ?>
        });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>