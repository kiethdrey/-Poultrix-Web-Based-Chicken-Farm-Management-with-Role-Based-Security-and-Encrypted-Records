<?php
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/audit_service.php';
check_permission([1, 2, 3]);

// Initialize variables for the "Add Flock" form
$flockName = $birdCount = $ageWeeks = $breed = $healthStatus = '';
$errors = [];

// Handle the "Add Flock" form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input from the modal form
    $flockName = trim($_POST['flock_name']);
    $birdCount = filter_input(INPUT_POST, 'bird_count', FILTER_VALIDATE_INT);
    $ageWeeks = filter_input(INPUT_POST, 'age_weeks', FILTER_VALIDATE_INT);
    $breed = trim($_POST['breed']);
    $healthStatus = trim($_POST['health_status']);
    // In a real app, this would come from the logged-in user's session.
    $farmId = 1;

    // Validation checks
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

    // If there are no validation errors, insert into the database
    if (empty($errors)) {
        // Calculate StartDate from the provided age in weeks
        $startDate = date('Y-m-d', strtotime("-$ageWeeks weeks"));

        $stmt = $conn->prepare("INSERT INTO FLOCK (FlockName, Breed, StartDate, Quantity, FarmID, HealthStatus, IsActive) VALUES (?, ?, ?, ?, ?, ?, TRUE)");
        $stmt->bind_param('sssiis', $flockName, $breed, $startDate, $birdCount, $farmId, $healthStatus);

        if ($stmt->execute()) {
            log_audit($_SESSION['user_id'], "Added a new flock: {$flockName} with {$birdCount} birds of breed {$breed}");
            // Redirect to the same page to show the updated list and prevent form resubmission
            header('Location: flockDetails.php?success=1');
            exit;
        } else {
            $errors[] = 'Error adding flock: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// --- Fetch all active flocks to display on the page ---
$flocks = [];
$sql = "SELECT 
            f.FlockID, f.FlockName, f.Breed, f.StartDate, f.Quantity, f.HealthStatus,
            DATEDIFF(CURDATE(), f.StartDate) as AgeDays,
            (SELECT MAX(pr.Date) FROM PRODUCTION_RECORD pr WHERE pr.FlockID = f.FlockID) as LastProductionDate,
            (SELECT SUM(pr.EggCount) FROM PRODUCTION_RECORD pr WHERE pr.FlockID = f.FlockID AND pr.Date >= CURDATE() - INTERVAL 7 DAY) as Last7DaysEggCount,
            (SELECT MAX(fr.Date) FROM FLOCK_RECORD fr WHERE fr.FlockID = f.FlockID AND fr.RecordType = 'Health Check') as LastCheckupDate
        FROM FLOCK f
        WHERE f.IsActive = TRUE ORDER BY f.FlockID DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['AgeWeeks'] = floor($row['AgeDays'] / 7);
        $last7DaysProduction = 0;
        if ($row['Last7DaysEggCount'] !== null && $row['Quantity'] > 0) {
            $avgDailyProduction = $row['Last7DaysEggCount'] / 7;
            $last7DaysProduction = ($avgDailyProduction / $row['Quantity']) * 100;
        }
        $row['ProductionPercentage'] = round($last7DaysProduction);
        $flocks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Flock Overview</title>
    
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
              'poultrix-red': '#EF4444',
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
                    <p class="text-gray-500 mt-1 dark:text-gray-400">Monitor and manage your poultry flocks</p>
                </div>
                <button id="addFlockBtn" class="flex items-center gap-2 text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <span>+</span>
                    <span>Add New Flock</span>
                </button>
            </div>

            <div class="border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="flockDetails.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Flock Overview</a>
                    <a href="dailyLogs.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Daily Logs</a>
                    <a href="healthRecords.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Health Records</a>
                </nav>
            </div>
            <div class="flex justify-between items-center mt-6">
                <div class="relative w-1/3">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <span class="text-gray-400">🔍</span>
                    </div>
                    <input type="search" id="flock-search" placeholder="Search flocks by name..." class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400"/>
                </div>
                <div class="flex gap-4">
                    <select id="health-filter" class="text-sm border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200"><option>All Health</option><option>Excellent</option><option>Good</option><option>Fair</option><option>Poor</option></select>
                    <select id="age-filter" class="text-sm border border-gray-300 rounded-lg bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200"><option>All Ages</option><option>Chicks</option><option>Layers</option><option>Broilers</option></select>
                </div>
            </div>

            <div class="mt-6 space-y-4" id="flock-cards-container">
                <?php if (empty($flocks)): ?>
                    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm text-center dark:bg-gray-900 dark:border-gray-700"> <p class="text-gray-500 dark:text-gray-400">No active flocks found. <button id="addFirstFlockBtn" class="text-poultrix-green font-semibold">Add a new flock</button> to get started.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($flocks as $flock): ?>
                        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flock-card dark:bg-gray-900 dark:border-gray-700" 
                             data-flock-id="<?php echo htmlspecialchars($flock['FlockID']); ?>"
                             data-flock-name="<?php echo htmlspecialchars(strtolower($flock['FlockName'])); ?>"
                             data-health-status="<?php echo htmlspecialchars($flock['HealthStatus']); ?>"
                             data-age-weeks="<?php echo htmlspecialchars($flock['AgeWeeks']); ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex gap-4">
                                    <div class="w-10 h-10 bg-green-100 flex items-center justify-center rounded-lg text-lg dark:bg-green-900/50 dark:text-green-300">🐔</div>
                                    <div>
                                        <h3 class="font-bold text-lg text-gray-900 dark:text-gray-100"><?php echo htmlspecialchars($flock['FlockName']); ?></h3>
                                        <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm text-gray-500 mt-1 dark:text-gray-400">
                                            <span><strong>Count:</strong> <?php echo htmlspecialchars($flock['Quantity']); ?> birds</span>
                                            <span><strong>Age:</strong> <?php echo htmlspecialchars($flock['AgeWeeks']); ?> weeks</span>
                                            <span><strong>Breed:</strong> <?php echo htmlspecialchars($flock['Breed']); ?></span>
                                            <span><strong>Production:</strong> <?php echo htmlspecialchars($flock['ProductionPercentage']); ?>%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-bold <?php 
                                        switch (strtolower($flock['HealthStatus'])) {
                                            case 'excellent': echo 'text-green-800 bg-green-200 dark:text-green-200 dark:bg-green-800'; break; // Fixed typo: bg-green- -> bg-green-200
                                            case 'good': echo 'text-blue-800 bg-blue-200 dark:text-blue-200 dark:bg-blue-800'; break;
                                            case 'fair': echo 'text-yellow-800 bg-yellow-200 dark:text-yellow-200 dark:bg-yellow-800'; break;
                                            case 'poor': echo 'text-red-800 bg-red-200 dark:text-red-200 dark:bg-red-800'; break;
                                            default: echo 'text-gray-800 bg-gray-200 dark:text-gray-200 dark:bg-gray-700';
                                        }
                                    ?> px-2 py-1 rounded-md"><?php echo htmlspecialchars($flock['HealthStatus']); ?></span>
                                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">Last checkup:<br><span><?php echo htmlspecialchars($flock['LastCheckupDate'] ? date('Y-m-d', strtotime($flock['LastCheckupDate'])) : 'N/A'); ?></span></p>
                                </div>
                            </div>
                            <div class="border-t border-gray-200 mt-4 pt-4 flex gap-6 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-400">
                                <button onclick='openFlockDetailsModal(<?php echo json_encode($flock); ?>)' class="flex items-center gap-2 hover:text-poultrix-green">👁️ View Details</button>
                                <a href="dailyLogs.php?flock_id=<?php echo htmlspecialchars($flock['FlockID']); ?>" class="flex items-center gap-2 hover:text-poultrix-green">➕ Add Log Entry</a>
                                <a href="healthRecords.php?flock_id=<?php echo htmlspecialchars($flock['FlockID']); ?>" class="flex items-center gap-2 hover:text-poultrix-green">❤️ Health Record</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div id="addFlockModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="addFlockModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-2xl mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Add New Flock</h2>
                <button id="closeModalBtn" class="text-gray-500 hover:text-gray-800 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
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

            <form action="flockDetails.php" method="POST" class="space-y-4">
                <div>
                    <label for="flock_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Flock Name</label>
                    <input type="text" id="flock_name" name="flock_name" placeholder="e.g., Flock D - Broilers" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($flockName); ?>" required>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="bird_count" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bird Count</label>
                        <input type="number" id="bird_count" name="bird_count" placeholder="500" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($birdCount); ?>" required>
                    </div>
                    <div>
                        <label for="age_weeks" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Age (weeks)</label>
                        <input type="number" id="age_weeks" name="age_weeks" placeholder="12" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" value="<?php echo htmlspecialchars($ageWeeks); ?>" required>
                    </div>
                </div>

                <div>
                    <label for="breed" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Breed</label>
                    <select id="breed" name="breed" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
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
                    <select id="health_status" name="health_status" class="mt-1 w-full border border-gray-300 rounded-lg p-2.5 focus:ring-poultrix-green focus:border-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required>
                        <option value="">Select status</option>
                        <option <?php if ($healthStatus === 'Excellent') echo 'selected'; ?>>Excellent</option>
                        <option <?php if ($healthStatus === 'Good') echo 'selected'; ?>>Good</option>
                        <option <?php if ($healthStatus === 'Fair') echo 'selected'; ?>>Fair</option>
                        <option <?php if ($healthStatus === 'Poor') echo 'selected'; ?>>Poor</option>
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-4">
                    <button type="button" id="cancelModalBtn" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500 dark:border-gray-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-poultrix-green text-white font-semibold hover:bg-green-700">Add Flock</button>
                </div>
            </form>
        </div>
    </div>

    <div id="flockDetailsModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="flockDetailsModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="detailsFlockName">Flock Details</h2>
                <button onclick="closeFlockDetailsModal()" class="text-gray-500 hover:text-gray-800 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
            </div>
            <div class="grid grid-cols-2 gap-4 text-sm mb-4">
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Breed</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsBreed"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Current Health Status</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsHealthStatus"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Current Count</p>
                    <p class="text-gray-800 font-semibold dark:text-gray-100" id="detailsQuantity"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Age</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsAge"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Start Date</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsStartDate"></p>
                </div>
                <div>
                    <p class="text-gray-500 font-medium dark:text-gray-400">Last Production Check</p>
                    <p class="text-gray-800 dark:text-gray-200" id="detailsLastProduction"></p>
                </div>
            </div>
            <div class="flex justify-end mt-6">
                <button onclick="closeFlockDetailsModal()" class="px-4 py-2 rounded-lg border text-gray-700 font-medium hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Close</button>
            </div>
        </div>
    </div>
    <?php
        // This is the correct place to close the connection,
        // after all HTML and components have been rendered.
        $conn->close();
    ?>

    <script>
        // Local script for this page's functionality (modal, search, filter)
        document.addEventListener('DOMContentLoaded', function() {
            // Modal Logic
            const modal = document.getElementById('addFlockModal');
            const modalPanel = document.getElementById('addFlockModalPanel');
            const addFlockBtn = document.getElementById('addFlockBtn');
            const addFirstFlockBtn = document.getElementById('addFirstFlockBtn');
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
                }, 300);
            };

            if(addFlockBtn) addFlockBtn.addEventListener('click', openModal);
            if(addFirstFlockBtn) addFirstFlockBtn.addEventListener('click', openModal);
            closeModalBtn.addEventListener('click', closeModal);
            cancelModalBtn.addEventListener('click', closeModal);
            
            modal.addEventListener('click', function(event) {
                if (event.target === modal) closeModal();
            });

            <?php if (!empty($errors)): ?>
                openModal();
            <?php endif; ?>

            const detailsModal = document.getElementById('flockDetailsModal');
            const detailsModalPanel = document.getElementById('flockDetailsModalPanel');

            // Make functions globally accessible by attaching to window
            window.openFlockDetailsModal = function(flock) {
                // Format dates
                const startDate = new Date(flock.StartDate).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                const lastProdDate = flock.LastProductionDate ? new Date(flock.LastProductionDate).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : 'N/A';

                // Populate modal
                document.getElementById('detailsFlockName').textContent = flock.FlockName;
                document.getElementById('detailsBreed').textContent = flock.Breed;
                document.getElementById('detailsHealthStatus').textContent = flock.HealthStatus;
                document.getElementById('detailsQuantity').textContent = flock.Quantity + ' birds';
                document.getElementById('detailsAge').textContent = flock.AgeWeeks + ' weeks old';
                document.getElementById('detailsStartDate').textContent = startDate;
                document.getElementById('detailsLastProduction').textContent = lastProdDate;

                // Open the modal
                detailsModal.classList.remove('hidden');
                requestAnimationFrame(() => {
                    detailsModal.classList.remove('opacity-0');
                    detailsModalPanel.classList.remove('opacity-0', 'scale-95');
                });
            }

            window.closeFlockDetailsModal = function() {
                detailsModal.classList.add('opacity-0');
                detailsModalPanel.classList.add('opacity-0', 'scale-95');
                setTimeout(() => {
                    detailsModal.classList.add('hidden');
                }, 300);
            }

            // Add event listener to close modal on outside click
            if (detailsModal) {
                detailsModal.addEventListener('click', function(event) {
                    if (event.target === detailsModal) closeFlockDetailsModal();
                });
            }
            // Search and Filter Logic
            const searchInput = document.getElementById('flock-search');
            const healthFilter = document.getElementById('health-filter');
            const ageFilter = document.getElementById('age-filter');
            const flockCards = document.querySelectorAll('.flock-card');

            function filterFlocks() {
                const searchTerm = searchInput.value.toLowerCase();
                const healthValue = healthFilter.value;
                const ageValue = ageFilter.value;

                flockCards.forEach(card => {
                    const flockName = card.dataset.flockName;
                    const healthStatus = card.dataset.healthStatus;
                    const ageWeeks = parseInt(card.dataset.ageWeeks, 10);

                    let isVisible = true;

                    if (searchTerm && !flockName.includes(searchTerm)) {
                        isVisible = false;
                    }
                    if (healthValue !== 'All Health' && healthValue !== healthStatus) {
                        isVisible = false;
                    }
                    if (ageValue !== 'All Ages') {
                        switch(ageValue) {
                            case 'Chicks':
                                if (ageWeeks > 8) isVisible = false;
                                break;
                            case 'Layers':
                                if (ageWeeks <= 18) isVisible = false;
                                break;
                            case 'Broilers':
                                if (ageWeeks < 6 || ageWeeks > 12) isVisible = false;
                                break;
                        }
                    }
                    card.style.display = isVisible ? 'block' : 'none';
                });
            }

            searchInput.addEventListener('input', filterFlocks);
            healthFilter.addEventListener('change', filterFlocks);
            ageFilter.addEventListener('change', filterFlocks);
        });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>