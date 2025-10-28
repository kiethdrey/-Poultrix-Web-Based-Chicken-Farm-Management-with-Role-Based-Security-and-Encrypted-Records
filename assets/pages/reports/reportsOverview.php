<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
// Config is loaded first, providing $conn and BASE_URL
require_once __DIR__ . '/../../../config.php';

// --- NEW DELETE HANDLER ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_record'])) {
    $record_id = $_POST['record_id'];
    $record_type = $_POST['record_type'];
    $table_name = '';
    $id_column = '';

    // Determine table and ID column from the 'type'
    switch ($record_type) {
        case 'Production':
            $table_name = 'production_record';
            $id_column = 'ProductionID';
            break;
        case 'Financial':
            $table_name = 'sales';
            $id_column = 'SaleID';
            break;
        case 'Health':
            $table_name = 'flock_record';
            $id_column = 'RecordID';
            break;
    }

    if ($table_name && $id_column) {
        // Perform the soft delete (archive)
        $stmt = $conn->prepare("UPDATE `{$table_name}` SET IsDeleted = 1 WHERE `{$id_column}` = ?");
        $stmt->bind_param("i", $record_id);
        $stmt->execute();
        $stmt->close();
        
        // Redirect to clear POST data
        header("Location: reportsOverview.php?archived=true");
        exit();
    }
}
// --- END NEW DELETE HANDLER ---


// --- Production Data ---
$prod_sql = "SELECT 
    (SELECT SUM(EggCount) FROM production_record WHERE IsDeleted = 0) as total_eggs, 
    (SELECT SUM(MortalityCount) FROM production_record WHERE IsDeleted = 0) as total_mortality, 
    (SELECT MAX(Date) FROM production_record WHERE IsDeleted = 0) as last_production_date";
$prod_result = $conn->query($prod_sql);
$production_data = $prod_result->fetch_assoc();

// --- Financial Data ---
$fin_sql = "SELECT 
    (SELECT SUM(Amount) FROM sales WHERE IsDeleted = 0) as total_sales, 
    (SELECT SUM(Amount) FROM expense WHERE IsDeleted = 0) as total_expenses,
    (SELECT MAX(SaleDate) FROM sales WHERE IsDeleted = 0) as last_financial_date";
$fin_result = $conn->query($fin_sql);
$financial_data = $fin_result->fetch_assoc();

// --- Health Data ---
$health_sql = "SELECT 
    (SELECT COUNT(*) FROM flock_record WHERE RecordType = 'Vaccination' AND IsDeleted = 0) as total_vaccinations, 
    (SELECT COUNT(*) FROM flock_record WHERE RecordType = 'Medication' AND IsDeleted = 0) as total_medications,
    (SELECT MAX(Date) FROM flock_record WHERE RecordType IN ('Vaccination', 'Medication') AND IsDeleted = 0) as last_health_date";
$health_result = $conn->query($health_sql);
$health_data = $health_result->fetch_assoc();

// --- Recent Reports Data (MODIFIED SQL to include ID) ---
$recent_reports_sql = "
    (SELECT 'Production' as type, ProductionID as id, `Date` as date, CONCAT(EggCount, ' eggs laid') as description FROM production_record WHERE IsDeleted = 0 ORDER BY `Date` DESC LIMIT 2)
    UNION ALL
    (SELECT 'Financial' as type, SaleID as id, SaleDate as date, CONCAT('Sale to ', CustomerName) as description FROM sales WHERE IsDeleted = 0 ORDER BY SaleDate DESC LIMIT 2)
    UNION ALL
    (SELECT 'Health' as type, RecordID as id, `Date` as date, CONCAT(RecordType, ': ', Medication) as description FROM flock_record WHERE RecordType IN ('Vaccination', 'Medication') AND IsDeleted = 0 ORDER BY `Date` DESC LIMIT 2)
    ORDER BY date DESC LIMIT 5";
$recent_reports_result = $conn->query($recent_reports_sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Reports & Analytics</title>
    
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
            }
          }
        }
      }
    </script>
</head>

<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">

    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>
    
    <div id="main-content" class="ml-64 flex-1 flex flex-col h-screen transition-all duration-300 ease-in-out">
        
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">

            <div class="flex justify-between items-start mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Reports & Analytics</h1>
                    <p class="text-gray-500 mt- dark:text-GRAY-400">Generate and view farm performance reports</p>
                </div>
                <div class="flex gap-3 items-center">
                    <button onclick="openExportModal('Financial')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        📊 Generate Report
                    </button>
                </div>
            </div>

            <div class="mt-4 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="reportsOverview.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Overview</a>
                    <a href="reportsProduction.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Production</a>
                    <a href="reportsFinancial.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Financial</a>
                    <a href="reportsHealth.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Health</a>
                    <a href="reportsArchived.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Archived</a>
                    <a href="reportsAutomation.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Automation</a>
                </nav>
            </div>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm flex flex-col justify-between dark:bg-gray-900 dark:border-gray-700">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-10 h-10 flex items-center justify-center bg-green-100 rounded-full text-2xl dark:bg-green-900/50 dark:text-green-300">📊</div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">📅 <?php echo $production_data['last_production_date'] ? date("m-d-y", strtotime($production_data['last_production_date'])) : 'N/A'; ?></span>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2 dark:text-gray-100">Production Report</h4>
                        <p class="text-sm text-gray-500 mb-4 dark:text-gray-400">Total Eggs: <?php echo number_format($production_data['total_eggs'] ?? 0); ?>, Total Mortality: <?php echo number_format($production_data['total_mortality'] ?? 0); ?></p>
                    </div>
                    <button onclick="openExportModal('Production')" class="w-full py-2 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-700 transition-colors">Generate Report</button>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm flex flex-col justify-between dark:bg-gray-900 dark:border-gray-700">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-10 h-10 flex items-center justify-center bg-blue-100 rounded-full text-2xl dark:bg-blue-900/50 dark:text-blue-300">💰</div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">📅 <?php echo $financial_data['last_financial_date'] ? date("m-d-y", strtotime($financial_data['last_financial_date'])) : 'N/A'; ?></span>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2 dark:text-gray-100">Financial Report</h4>
                        <p class="text-sm text-gray-500 mb-4 dark:text-gray-400">Sales: ₱<?php echo number_format($financial_data['total_sales'] ?? 0, 2); ?>, Expenses: ₱<?php echo number_format($financial_data['total_expenses'] ?? 0, 2); ?></p>
                    </div>
                    <button onclick="openExportModal('Financial')" class="w-full py-2 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-700 transition-colors">Generate Report</button>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm flex flex-col justify-between dark:bg-gray-900 dark:border-gray-700">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-10 h-10 flex items-center justify-center bg-purple-100 rounded-full text-2xl dark:bg-purple-900/50 dark:text-purple-300">📈</div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">📅 <?php echo $health_data['last_health_date'] ? date("m-d-y", strtotime($health_data['last_health_date'])) : 'N/A'; ?></span>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2 dark:text-gray-100">Health Report</h4>
                        <p class="text-sm text-gray-500 mb-4 dark:text-gray-400">Vaccinations: <?php echo $health_data['total_vaccinations'] ?? 0; ?>, Medications: <?php echo $health_data['total_medications'] ?? 0; ?></p>
                    </div>
                    <button onclick="openExportModal('Health')" class="w-full py-2 bg-poultrix-green text-white font-semibold rounded-lg hover:bg-green-700 transition-colors">Generate Report</button>
                </div>
            </div>

            <div class="mt-10">
                <div class="flex justify-between items-center border-b border-gray-200 pb-3 mb-4 dark:border-gray-700">
                    <h3 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Recent Reports</h3>
                </div>

                <div class="space-y-3">
                    <?php while($report = $recent_reports_result->fetch_assoc()): ?>
                    <div class="flex justify-between items-center bg-white p-4 rounded-xl border border-gray-200 hover:shadow-md transition-shadow dark:bg-gray-900 dark:border-gray-700 dark:hover:bg-gray-800">
                        <div class="flex items-center gap-4 flex-1">
                            <div class="text-2xl text-gray-600 dark:text-gray-400">📄</div>
                            <div>
                                <p class="font-medium text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($report['type']); ?> Report - <?php echo date("F j, Y", strtotime($report['date'])); ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($report['description']); ?></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-poultrix-green dark:bg-green-900/50 dark:text-green-300">Ready</span>
                            <button onclick="window.location.href='../reports/export.php?report=<?php echo urlencode($report['type']); ?>&format=pdf'" class="w-8 h-8 flex items-center justify-center rounded-full text-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700" title="Download">⬇</button>
                            
                            <button onclick="openDeleteModal(<?php echo $report['id']; ?>, '<?php echo $report['type']; ?>')" class="w-8 h-8 flex items-center justify-center rounded-full text-lg text-red-500 hover:bg-red-100 dark:text-red-400 dark:hover:bg-red-900/50" title="Archive">🗑️</button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                    <?php if ($recent_reports_result->num_rows === 0): ?>
                        <div class="text-center text-gray-500 p-4 bg-white rounded-xl border border-gray-200 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-400">No recent reports found.</div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="deleteModal" class="fixed inset-0 bg-gray-800 bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md transform transition-all duration-300 ease-in-out scale-95 dark:bg-gray-800">
            <div class="flex justify-between items-center border-b pb-3 dark:border-gray-700">
                <h3 class="text-xl font-semibold text-red-700 dark:text-red-400">Confirm Archive</h3>
                <button onclick="closeDeleteModal()" class="text-gray-500 hover:text-gray-800 text-2xl dark:text-gray-400 dark:hover:text-gray-200">&times;</button>
            </div>
            <div class="mt-4">
                <p class="text-sm text-gray-600 mb-4 dark:text-gray-300">Are you sure you want to archive this report? It will be moved to the "Archived" tab and hidden from this view.</p>
                
                <form id="deleteForm" action="reportsOverview.php" method="POST" class="m-0">
                    <input type="hidden" id="deleteRecordId" name="record_id" value="">
                    <input type="hidden" id="deleteRecordType" name="record_type" value="">
                    <input type="hidden" name="delete_record" value="1">
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" onclick="closeDeleteModal()" class="text-sm font-semibold text-gray-700 bg-gray-100 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
                            Cancel
                        </button>
                        <button type="submit" class="text-sm font-semibold text-white bg-red-600 px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                            Yes, Archive It
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="exportModal" class="modal fixed inset-0 bg-gray-900/40 flex items-center justify-center z-50 hidden opacity-0">
        <div class="modal-content bg-white dark:bg-gray-900 dark:border-gray-700 rounded-2xl shadow-lg w-full max-w-sm p-6 relative transform scale-95">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-400">Export Report</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Select the format for your report.</p>
                </div>
                <button onclick="closeExportModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
            </div>
            <div class="flex justify-around mt-6">
                <button onclick="exportReport('csv')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                    <span>CSV</span>
                </button>
                <button onclick="exportReport('pdf')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>PDF</span>
                </button>
                <button onclick="exportReport('excel')" class="flex flex-col items-center gap-2 text-gray-700 hover:text-poultrix-green">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2h-2m-4-4h4a2 2 0 012 2v10m-6-2H7a2 2 0 01-2-2V7a2 2 0 012-2h2"></path></svg>
                    <span>Excel</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        // --- Export Modal ---
        const exportModal = document.getElementById('exportModal');
        const reportTypeSpan = document.getElementById('reportType');
        let currentReportType = '';

        function openExportModal(reportType = 'General') {
            currentReportType = reportType;
            reportTypeSpan.textContent = reportType;
            exportModal.classList.remove('hidden');
            setTimeout(() => {
                exportModal.querySelector('.transform').classList.remove('scale-95');
            }, 10);
        }

        function closeExportModal() {
            exportModal.querySelector('.transform').classList.add('scale-95');
            setTimeout(() => {
                exportModal.classList.add('hidden');
            }, 300);
        }

        function exportReport(format) {
            window.location.href = `<?php echo BASE_URL; ?>/assets/pages/reports/export.php?report=${currentReportType}&format=${format}`;
            closeExportModal();
        }

        // --- NEW: Delete Modal ---
        const deleteModal = document.getElementById('deleteModal');
        const deleteRecordId = document.getElementById('deleteRecordId');
        const deleteRecordType = document.getElementById('deleteRecordType');

        function openDeleteModal(id, type) {
            // Set the hidden form values
            deleteRecordId.value = id;
            deleteRecordType.value = type;
            
            // Show the modal
            deleteModal.classList.remove('hidden');
            setTimeout(() => {
                deleteModal.querySelector('.transform').classList.remove('scale-95');
            }, 10);
        }

        function closeDeleteModal() {
            // Check if modal exists before trying to query it
            if (deleteModal) {
                deleteModal.querySelector('.transform').classList.add('scale-95');
                setTimeout(() => {
                    deleteModal.classList.add('hidden');
                }, 300);
            }
        }

        // --- MODIFIED: Keydown Listener ---
        document.addEventListener('keydown', function (event) {
            if (event.key === "Escape") {
                closeExportModal();
                closeDeleteModal();
            }
        });
    </script>

    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>