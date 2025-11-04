<?php
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/audit_service.php';
check_permission([1, 2, 3]);

// Initialize variables
$flock_id = isset($_GET['flock_id']) ? (int)$_GET['flock_id'] : 0;
$flocks = [];
$logs = [];
$flock_name = 'All Flocks';

// Fetch all flocks for the dropdown
$flock_result = $conn->query("SELECT FlockID, FlockName FROM FLOCK WHERE IsActive = TRUE ORDER BY FlockName");
if ($flock_result) {
    while ($row = $flock_result->fetch_assoc()) {
        $flocks[] = $row;
    }
}

// Handle form submission for adding a new log
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_log'])) {
    $log_flock_id = filter_input(INPUT_POST, 'flock_id', FILTER_VALIDATE_INT);
    $log_date = trim($_POST['log_date']);
    $egg_count = filter_input(INPUT_POST, 'egg_count', FILTER_VALIDATE_INT);
    $mortality_count = filter_input(INPUT_POST, 'mortality_count', FILTER_VALIDATE_INT);
    $notes = trim($_POST['notes']);

    // Basic validation
    if ($log_flock_id && $log_date && $egg_count !== false && $mortality_count !== false) {
        // Insert into PRODUCTION_RECORD
        $stmt_prod = $conn->prepare("INSERT INTO PRODUCTION_RECORD (FlockID, Date, EggCount, MortalityCount) VALUES (?, ?, ?, ?)");
        $stmt_prod->bind_param('isii', $log_flock_id, $log_date, $egg_count, $mortality_count);
        if($stmt_prod->execute()){
            log_audit($_SESSION['user_id'], "Added a daily log for flock ID {$log_flock_id}: {$egg_count} eggs, {$mortality_count} mortalities.");
        }
        $stmt_prod->close();

        // Insert notes into FLOCK_RECORD if provided
        if (!empty($notes)) {
            $recordType = 'Daily Note';
            $stmt_notes = $conn->prepare("INSERT INTO FLOCK_RECORD (FlockID, Date, RecordType, Notes) VALUES (?, ?, ?, ?)");
            $stmt_notes->bind_param('isss', $log_flock_id, $log_date, $recordType, $notes);
            $stmt_notes->execute();
            $stmt_notes->close();
        }
        
        // Redirect to the same page to prevent form resubmission
        header("Location: dailyLogs.php?flock_id=" . $log_flock_id . "&success=1");
        exit;
    }
}


// Fetch logs for the selected flock or all flocks
$sql = "SELECT pr.Date, pr.EggCount, pr.MortalityCount, f.FlockName, fr.Notes
        FROM PRODUCTION_RECORD pr
        JOIN FLOCK f ON pr.FlockID = f.FlockID
        LEFT JOIN FLOCK_RECORD fr ON pr.FlockID = fr.FlockID AND pr.Date = fr.Date AND fr.RecordType = 'Daily Note'";

if ($flock_id) {
    $sql .= " WHERE pr.FlockID = ? ORDER BY pr.Date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $flock_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Get selected flock name for the header
    $selected_flock_stmt = $conn->prepare("SELECT FlockName FROM FLOCK WHERE FlockID = ?");
    $selected_flock_stmt->bind_param('i', $flock_id);
    $selected_flock_stmt->execute();
    $selected_flock_result = $selected_flock_stmt->get_result();
    if($selected_flock_result && $selected_flock_result->num_rows > 0){
        $flock_name = $selected_flock_result->fetch_assoc()['FlockName'];
    }
    $selected_flock_stmt->close();

} else {
    $sql .= " ORDER BY pr.Date DESC, f.FlockName ASC";
    $result = $conn->query($sql);
}

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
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
    <title>Poultrix - Daily Logs</title>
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
                    <p class="text-gray-500 mt-1 dark:text-gray-400">Record and view daily production logs</p>
                </div>
                <button id="addLogBtn" class="flex items-center gap-2 text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <span>+</span>
                    <span>Add New Log</span>
                </button>
            </div>

            <div class="border-b border-gray-200">
                <nav class="flex gap-6 -mb-px">
                    <a href="flockDetails.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Flock Overview</a>
                    <a href="dailyLogs.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Daily Logs</a>
                    <a href="healthRecords.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Health Records</a>
                </nav>
            </div>

            <div class="mt-6">
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-semibold text-lg text-gray-800 dark:text-gray-100">Daily Production Logs for: <?php echo htmlspecialchars($flock_name); ?></h3>
                        <form>
                            <select name="flock_id" onchange="this.form.submit()" class="text-sm border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                <option value="0">All Flocks</option>
                                <?php foreach ($flocks as $f):
                                    $selected = ($f['FlockID'] == $flock_id) ? 'selected' : '';
                                    echo "<option value=\"{$f['FlockID']}\" $selected>" . htmlspecialchars($f['FlockName']) . "</option>";
                                endforeach; ?>
                            </select>
                        </form>
                    </div>

                    <div class="space-y-4" id="daily-logs-container">
                        <?php if (empty($logs)): ?>
                            <p class="text-gray-500 p-4 text-center dark:text-gray-400">No daily logs found for this selection.</p>
                        <?php else:
                            foreach ($logs as $log): ?>
                                <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 dark:bg-gray-800 ">
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="font-bold text-poultrix-green bg-green-50 px-3 py-1 rounded-md text-sm dark:bg-green-900/50 dark:text-green-300"><?php echo htmlspecialchars($log['FlockName']); ?></span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400"><?php echo date('M d, Y', strtotime($log['Date'])); ?></span>
                                    </div>
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm mt-2 dark:text-gray-300">
                                        <div><strong>Eggs:</strong> <?php echo htmlspecialchars($log['EggCount']); ?></div>
                                        <div><strong>Mortality:</strong> <?php echo htmlspecialchars($log['MortalityCount']); ?></div>
                                        <div class="col-span-2 md:col-span-1"><strong>Notes:</strong> <?php echo htmlspecialchars($log['Notes'] ?? 'N/A'); ?></div>
                                    </div>
                                </div>
                            <?php endforeach;
                        endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="addLogModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="addLogModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-xl text-gray-800 dark:text-gray-300">Add New Log Entry</h3>
                <button id="closeModalBtn" class="text-gray-500 hover:text-gray-800 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <form action="dailyLogs.php" method="POST" class="space-y-4">
                <div>
                    <label for="flock_id_form" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Flock</label>
                    <select id="flock_id_form" name="flock_id" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                        <option value="">Select a flock</option>
                        <?php foreach ($flocks as $f):
                            // Pre-select the flock if viewing a specific flock's logs
                            $selected = ($f['FlockID'] == $flock_id) ? 'selected' : '';
                            echo "<option value=\"{$f['FlockID']}\" $selected>" . htmlspecialchars($f['FlockName']) . "</option>";
                        endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="log_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date</label>
                    <input type="date" id="log_date" name="log_date" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="egg_count" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Egg Count</label>
                        <input type="number" id="egg_count" name="egg_count" min="0" placeholder="e.g., 450" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required>
                    </div>
                    <div>
                        <label for="mortality_count" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mortality</label>
                        <input type="number" id="mortality_count" name="mortality_count" min="0" placeholder="e.g., 1" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" required>
                    </div>
                </div>
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Any observations..." class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" id="cancelModalBtn" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500 dark:border-gray-600">Cancel</button>
                    <button type="submit" name="add_log" class="px-4 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Save Log</button>
                </div>
            </form>
        </div>
    </div>

    <?php $conn->close(); ?>

    <script>
        // Local script for this page's modal
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('addLogModal');
            const modalPanel = document.getElementById('addLogModalPanel');
            const addLogBtn = document.getElementById('addLogBtn');
            const closeModalBtn = document.getElementById('closeModalBtn');
            const cancelModalBtn = document.getElementById('cancelModalBtn');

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
                }, 300); // Duration must match Tailwind CSS duration-300
            };

            addLogBtn.addEventListener('click', openModal);
            closeModalBtn.addEventListener('click', closeModal);
            cancelModalBtn.addEventListener('click', closeModal);
            
            modal.addEventListener('click', function(event) {
                if (event.target === modal) {
                    closeModal();
                }
            });
        });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>