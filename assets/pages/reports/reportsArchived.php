<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['restore_record'])) {
    $record_id = $_POST['record_id'];
    $record_type = $_POST['record_type'];
    $table_name = '';
    $id_column = '';

    switch ($record_type) {
        case 'Sale':
            $table_name = 'SALES';
            $id_column = 'SaleID';
            break;
        case 'Expense':
            $table_name = 'EXPENSE';
            $id_column = 'ExpenseID';
            break;
        case 'Production':
            $table_name = 'PRODUCTION_RECORD';
            $id_column = 'ProductionID';
            break;
    }

    if ($table_name && $id_column) {
        $stmt = $conn->prepare("UPDATE `{$table_name}` SET IsDeleted = 0 WHERE `{$id_column}` = ?");
        $stmt->bind_param("i", $record_id);
        $stmt->execute();
        $stmt->close();
        header("Location: reportsArchived.php?restored=true");
        exit();
    }
}


// Archived Data
$archived_sql = "
    (SELECT 'Sale' as type, SaleID as id, SaleDate as date, CONCAT('Sale to ', CustomerName) as description, Amount FROM SALES WHERE IsDeleted = 1)
    UNION ALL
    (SELECT 'Expense' as type, ExpenseID as id, `Date` as date, Description as description, Amount FROM EXPENSE WHERE IsDeleted = 1)
    UNION ALL
    (SELECT 'Production' as type, ProductionID as id, `Date` as date, CONCAT(EggCount, ' eggs, ', MortalityCount, ' mortality') as description, NULL as Amount FROM PRODUCTION_RECORD WHERE IsDeleted = 1)
    ORDER BY date DESC";

$archived_result = $conn->query($archived_sql);
$archived_count = $archived_result->num_rows;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Reports & Analytics</title>
    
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
    
    <div id="main-content" class="ml-64 flex-1 flex flex-col h-screen transition-all duration-300 ease-in-out">
        
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">

            <div class="flex justify-between items-start mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Reports & Analytics</h1>
                    <p class="text-gray-500 mt-1 dark:text-gray-400">Generate and view farm performance reports</p>
                </div>
                <div class="flex gap-3 items-center">
                    <button onclick="openExportModal('Archived')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        📊 Generate Report
                    </button>
                </div>
            </div>

            <div class="mt-4 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="reportsOverview.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Overview</a>
                    <a href="reportsProduction.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Production</a>
                    <a href="reportsFinancial.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Financial</a>
                    <a href="reportsHealth.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Health</a>
                    <a href="reportsArchived.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Archived</a>
                    <a href="reportsAutomation.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Automation</a>
                </nav>
            </div>

            <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg flex items-start gap-3 dark:bg-yellow-900/30 dark:border-yellow-700/50 dark:text-yellow-300">
                <span class="text-2xl pt-0.5">⚠️</span>
                <div>
                    <p class="font-semibold text-sm dark:text-yellow-200">Archive Policy</p>
                    <p class="text-xs">These records are marked for deletion and can be restored. Actual deletion policy can be configured in the Automation tab.</p>
                </div>
            </div>

            <div class="mt-6 bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                <div class="flex justify-between items-center mb-4 border-b border-gray-100 pb-3 dark:border-gray-800">
                    <h3 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Archived Records</h3>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400"><?php echo $archived_count; ?> archived</span>
                </div>

                <div class="space-y-3">
                    <?php if ($archived_count > 0): ?>
                        <?php while($row = $archived_result->fetch_assoc()): ?>
                            <div class="flex justify-between items-center p-3 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors dark:border-gray-800 dark:hover:bg-gray-800">
                                <div class="flex items-center gap-4 flex-1">
                                    <div class="text-2xl text-gray-600 dark:text-gray-400">📄</div>
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-800 truncate dark:text-gray-100"><?php echo htmlspecialchars($row['description']); ?></p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo htmlspecialchars($row['type']); ?> • <?php echo date('M d, Y', strtotime($row['date'])); ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300">Archived</span>
                                    <form action="reportsArchived.php" method="POST" class="m-0">
                                        <input type="hidden" name="record_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="record_type" value="<?php echo $row['type']; ?>">
                                        <button type="submit" name="restore_record" class="w-8 h-8 flex items-center justify-center rounded-full text-lg text-poultrix-green hover:bg-green-100 dark:text-green-400 dark:hover:bg-green-900/50" title="Restore">🔄</button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-center text-gray-500 py-8 dark:text-gray-400">No archived records found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="exportModal" class="fixed inset-0 bg-gray-800 bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md transform transition-all duration-300 ease-in-out scale-95 dark:bg-gray-800">
            <div class="flex justify-between items-center border-b pb-3 dark:border-gray-700">
                <h3 class="text-xl font-semibold dark:text-gray-100">Export Report</h3>
                <button onclick="closeExportModal()" class="text-gray-500 hover:text-gray-800 text-2xl dark:text-gray-400 dark:hover:text-gray-200">&times;</button>
            </div>
            <div class="mt-4">
                <p class="text-sm text-gray-600 mb-4 dark:text-gray-300">Select the format to export the <span id="reportType" class="font-semibold dark:text-gray-100"></span> report.</p>
                <div class="flex justify-around">
                    <button onclick="exportReport('csv')" class="flex flex-col items-center justify-center p-4 rounded-lg hover:bg-gray-100 transition-colors dark:hover:bg-gray-700">
                        <img src="https://img.icons8.com/color/48/000000/csv.png" alt="CSV" class="w-12 h-12">
                        <span class="mt-2 text-sm font-medium dark:text-gray-300">CSV</span>
                    </button>
                    <button onclick="exportReport('excel')" class="flex flex-col items-center justify-center p-4 rounded-lg hover:bg-gray-100 transition-colors dark:hover:bg-gray-700">
                        <img src="https://img.icons8.com/color/48/000000/ms-excel.png" alt="Excel" class="w-12 h-12">
                        <span class="mt-2 text-sm font-medium dark:text-gray-300">Excel</span>
                    </button>
                    <button onclick="exportReport('pdf')" class="flex flex-col items-center justify-center p-4 rounded-lg hover:bg-gray-100 transition-colors dark:hover:bg-gray-700">
                        <img src="https://img.icons8.com/color/48/000000/pdf.png" alt="PDF" class="w-12 h-12">
                        <span class="mt-2 text-sm font-medium dark:text-gray-300">PDF</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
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
            // FIX 3: Using BASE_URL for robust export path
            window.location.href = `<?php echo BASE_URL; ?>/assets/pages/reports/export.php?report=${currentReportType}&format=${format}`;
            closeExportModal();
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === "Escape") {
                closeExportModal();
            }
        });
    </script>
    
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>