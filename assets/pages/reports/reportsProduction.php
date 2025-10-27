<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

// Production Data
$prod_sql = "SELECT 
    SUM(EggCount) as total_eggs, 
    AVG(EggCount) as daily_avg, 
    SUM(MortalityCount) as total_mortality 
    FROM production_record WHERE IsDeleted = 0 AND Date >= CURDATE() - INTERVAL 30 DAY";
$prod_result = $conn->query($prod_sql);
$production_data = $prod_result->fetch_assoc();

// For production rate and feed conversion, more complex queries involving flock and feed tables are needed.
// Using placeholders for now.
$production_rate = 89.2; // Placeholder
$feed_conversion = 2.1; // Placeholder

// Production Trends Data (last 30 days)
$trends_sql = "SELECT Date, SUM(EggCount) as eggs, SUM(MortalityCount) as mortality FROM production_record WHERE IsDeleted = 0 AND Date >= CURDATE() - INTERVAL 30 DAY GROUP BY Date ORDER BY Date ASC";
$trends_result = $conn->query($trends_sql);
$dates = [];
$egg_counts = [];
$mortality_counts = [];
while($row = $trends_result->fetch_assoc()) {
    $dates[] = date("M d", strtotime($row['Date']));
    $egg_counts[] = $row['eggs'];
    $mortality_counts[] = $row['mortality'];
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
                    <button onclick="openExportModal('Production')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        📊 Generate Report
                    </button>
                </div>
            </div>

            <div class="mt-4 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="reportsOverview.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Overview</a>
                    <a href="reportsProduction.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Production</a>
                    <a href="reportsFinancial.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Financial</a>
                    <a href="reportsHealth.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Health</a>
                    <a href="reportsArchived.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Archived</a>
                    <a href="reportsAutomation.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Automation</a>
                </nav>
            </div>

            <div class="mt-6 grid grid-cols-2 md:grid-cols-5 gap-6">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Total Eggs</p>
                    <p class="text-3xl font-bold text-poultrix-green mt-1" id="total-eggs"><?php echo number_format($production_data['total_eggs'] ?? 0); ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">This month</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Daily Average</p>
                    <p class="text-3xl font-bold text-blue-600 mt-1" id="daily-avg"><?php echo number_format($production_data['daily_avg'] ?? 0, 0); ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">eggs/day</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Mortality</p>
                    <p class="text-3xl font-bold text-red-600 mt-1" id="mortality-count"><?php echo number_format($production_data['total_mortality'] ?? 0); ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">birds</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Feed Conversion</p>
                    <p class="text-3xl font-bold text-yellow-600 mt-1" id="feed-conversion"><?php echo $feed_conversion; ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">kg feed/kg eggs</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Production Rate</p>
                    <p class="text-3xl font-bold text-purple-600 mt-1" id="production-rate"><?php echo $production_rate; ?>%</p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">efficiency</p>
                </div>
            </div>

            <div class="mt-8 bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Production Trends (Last 30 Days)</h3>
                <div class="h-80">
                    <canvas id="productionChart"></canvas>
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
                        <img src="httpsG://img.icons8.com/color/48/000000/pdf.png" alt="PDF" class="w-12 h-12">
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

        // Chart.js script
        const ctx = document.getElementById('productionChart').getContext('2d');
        const isDarkMode = document.documentElement.classList.contains('dark');
        const tickColor = isDarkMode ? 'rgba(255, 255, 255, 0.7)' : 'rgba(0, 0, 0, 0.7)';
        const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
        const legendColor = isDarkMode ? '#E5E7EB' : '#374151';

        let productionChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dates); ?>,
                datasets: [{
                    label: 'Eggs Laid',
                    data: <?php echo json_encode($egg_counts); ?>,
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.3,
                    fill: true
                }, {
                    label: 'Mortality',
                    data: <?php echo json_encode($mortality_counts); ?>,
                    borderColor: '#EF4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { color: tickColor },
                        grid: { color: gridColor }
                    }
                },
                x: {
                         ticks: { color: tickColor },
                         grid: { display: false }
                    }
                }
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: legendColor }
                    }
                }
            }
        });

        document.addEventListener('themeChanged', (e) => {
            const isDarkModeUpdate = e.detail.theme === 'dark';
            const newTickColor = isDarkModeUpdate ? 'rgba(255, 255, 255, 0.7)' : 'rgba(0, 0, 0, 0.7)';
            const newGridColor = isDarkModeUpdate ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
            const newLegendColor = isDarkModeUpdate ? '#E5E7EB' : '#374151';

            if (productionChart) { // Check if chart exists
                 productionChart.options.scales.y.ticks.color = newTickColor;
                 productionChart.options.scales.x.ticks.color = newTickColor;
                 productionChart.options.scales.y.grid.color = newGridColor;
                 productionChart.options.plugins.legend.labels.color = newLegendColor;
                 productionChart.update();
            }
        });

    </script>

    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>