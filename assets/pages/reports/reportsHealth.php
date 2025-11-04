<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);

// --- FIX 1: Add Cache-Control Headers ---
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies

require_once __DIR__ . '/../../../config.php';

// --- Health Data SQL (Corrected for Total Treatments) ---
$health_sql = "SELECT
    (SELECT COUNT(*) FROM FLOCK WHERE HealthStatus = 'Good' AND IsDeleted = 0) as healthy_flocks,
    (SELECT COUNT(*) FROM FLOCK WHERE IsDeleted = 0) as total_flocks,
    (SELECT COUNT(*) FROM FLOCK_RECORD WHERE RecordType = 'Medication' AND IsDeleted = 0) as total_treatments,
    (SELECT COUNT(*) FROM FLOCK_RECORD WHERE RecordType = 'Vaccination' AND IsDeleted = 0) as total_vaccinations,
    (SELECT SUM(MortalityCount) FROM PRODUCTION_RECORD WHERE IsDeleted = 0 AND Date >= CURDATE() - INTERVAL 30 DAY) as total_mortality,
    (SELECT SUM(Quantity) FROM FLOCK WHERE IsDeleted = 0) as total_birds
    ";
$health_result = $conn->query($health_sql);
$health_data = $health_result->fetch_assoc();

$mortality_rate = ($health_data['total_birds'] > 0) ? (($health_data['total_mortality'] ?? 0) / $health_data['total_birds']) * 100 : 0;

// --- FIX: Health Trends Data (Changed to Last 1 Year) ---
$trends_sql = "SELECT Date,
    SUM(CASE WHEN RecordType = 'Vaccination' THEN 1 ELSE 0 END) as vaccinations,
    SUM(CASE WHEN RecordType = 'Medication' THEN 1 ELSE 0 END) as medications
    FROM FLOCK_RECORD
    WHERE IsDeleted = 0 AND Date >= CURDATE() - INTERVAL 1 YEAR -- Changed from 30 DAY
    GROUP BY Date ORDER BY Date ASC";
$trends_result = $conn->query($trends_sql);
$dates = [];
$vaccination_counts = [];
$medication_counts = [];
if ($trends_result) {
    while($row = $trends_result->fetch_assoc()) {
        $dates[] = date("M d, Y", strtotime($row['Date'])); // Added Year for clarity
        $vaccination_counts[] = $row['vaccinations'];
        $medication_counts[] = $row['medications'];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Reports & Analytics</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <button onclick="openExportModal('Health')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        📊 Generate Report
                    </button>
                </div>
            </div>

            <div class="mt-4 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="reportsOverview.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Overview</a>
                    <a href="reportsProduction.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Production</a>
                    <a href="reportsFinancial.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Financial</a>
                    <a href="reportsHealth.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Health</a>
                    <a href="reportsArchived.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Archived</a>
                    <a href="reportsAutomation.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Automation</a>
                </nav>
            </div>

            <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-6">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Healthy Flocks</p>
                    <p class="text-3xl font-bold text-poultrix-green mt-1" id="healthy-flocks"><?php echo $health_data['healthy_flocks'] ?? 0; ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">of <?php echo $health_data['total_flocks'] ?? 0; ?> total</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Medications</p>
                    <p class="text-3xl font-bold text-yellow-600 mt-1" id="treatments-count"><?php echo $health_data['total_treatments'] ?? 0; ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">recorded (all time)</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Vaccinations</p>
                    <p class="text-3xl font-bold text-blue-600 mt-1" id="vaccinations-count"><?php echo $health_data['total_vaccinations'] ?? 0; ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">administered (all time)</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Mortality Rate</p>
                    <p class="text-3xl font-bold text-red-600 mt-1" id="mortality-rate"><?php echo number_format($mortality_rate, 2); ?>%</p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">last 30 days</p>
                </div>
            </div>

            <div class="mt-8 bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Health Trends</h3>
                <div class="h-80">
                    <canvas id="healthChart"></canvas>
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
            if (exportModal && !exportModal.classList.contains('hidden')) {
                exportModal.querySelector('.transform').classList.add('scale-95');
                setTimeout(() => {
                    exportModal.classList.add('hidden');
                }, 300);
            }
        }

        function exportReport(format) {
            window.location.href = `<?php echo BASE_URL; ?>/assets/pages/reports/export.php?report=${currentReportType}&format=${format}`;
            closeExportModal();
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === "Escape") {
                closeExportModal();
            }
        });

        // Chart.js script (getContext is already corrected)
        const ctx = document.getElementById('healthChart').getContext('2d');

        const isDarkMode = document.documentElement.classList.contains('dark');
        const tickColor = isDarkMode ? 'rgba(255, 255, 255, 0.7)' : 'rgba(0, 0, 0, 0.7)';
        const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
        const legendColor = isDarkMode ? '#E5E7EB' : '#374151';

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($dates); ?>, // Dates from the last year
                datasets: [{
                    label: 'Vaccinations',
                    data: <?php echo json_encode($vaccination_counts); ?>,
                    backgroundColor: '#3B82F6', // Blue
                }, {
                    label: 'Medications',
                    data: <?php echo json_encode($medication_counts); ?>,
                    backgroundColor: '#F59E0B', // Yellow/Amber
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        stacked: true,
                         ticks: {
                            stepSize: 1, // Ensure y-axis steps by 1
                            callback: function(value) {if (Number.isInteger(value)) {return value;}} // Show only integer values
                        }
                    },
                    x: {
                        stacked: true
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });

        document.addEventListener('themeChanged', (e) => {
            const isDarkModeUpdate = e.detail.theme === 'dark';
            const newTickColor = isDarkModeUpdate ? 'rgba(255, 255, 255, 0.7)' : 'rgba(0, 0, 0, 0.7)';
            const newGridColor = isDarkModeUpdate ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
            const newLegendColor = isDarkModeUpdate ? '#E5E7EB' : '#374151';

            if (healthChart) { // Check if chart exists
                healthChart.options.scales.y.ticks.color = newTickColor;
                healthChart.options.scales.x.ticks.color = newTickColor;
                healthChart.options.scales.y.grid.color = newGridColor;
                healthChart.options.plugins.legend.labels.color = newLegendColor;
                healthChart.update();
            }
        });
    </script>

    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>