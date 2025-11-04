<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]);
require_once __DIR__ . '/../../../config.php';

// Financial Data
$fin_sql = "SELECT 
    (SELECT SUM(Amount) FROM SALES WHERE IsDeleted = 0) as total_sales, 
    (SELECT SUM(Amount) FROM EXPENSE WHERE IsDeleted = 0) as total_expenses";
$fin_result = $conn->query($fin_sql);
$financial_data = $fin_result->fetch_assoc();

$total_sales = $financial_data['total_sales'] ?? 0;
$total_expenses = $financial_data['total_expenses'] ?? 0;
$net_profit = $total_sales - $total_expenses;
$profit_margin = ($total_sales > 0) ? ($net_profit / $total_sales) * 100 : 0;

// Revenue Breakdown Data
$revenue_sql = "SELECT ProductType, SUM(Amount) as total FROM SALES WHERE IsDeleted = 0 GROUP BY ProductType";
$revenue_result = $conn->query($revenue_sql);
$revenue_labels = [];
$revenue_data = [];
while($row = $revenue_result->fetch_assoc()) {
    $revenue_labels[] = $row['ProductType'];
    $revenue_data[] = $row['total'];
}

// Expense Categories Data
$expense_sql = "SELECT Category, SUM(Amount) as total FROM EXPENSE WHERE IsDeleted = 0 GROUP BY Category";
$expense_result = $conn->query($expense_sql);
$expense_labels = [];
$expense_data = [];
while($row = $expense_result->fetch_assoc()) {
    $expense_labels[] = $row['Category'];
    $expense_data[] = $row['total'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Reports & Analytics</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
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
                    <button onclick="openExportModal('Financial')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        📊 Generate Report
                    </button>
                </div>
            </div>

            <div class="mt-4 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="reportsOverview.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Overview</a>
                    <a href="reportsProduction.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Production</a>
                    <a href="reportsFinancial.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Financial</a>
                    <a href="reportsHealth.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Health</a>
                    <a href="reportsArchived.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Archived</a>
                    <a href="reportsAutomation.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm dark:text-gray-400 dark:hover:text-gray-200 dark:hover:border-gray-500">Automation</a>
                </nav>
            </div>

            <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-6">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Total Revenue</p>
                    <p class="text-3xl font-bold text-poultrix-green mt-1" id="total-revenue">₱<?php echo number_format($total_sales, 2); ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">This month</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Total Expenses</p>
                    <p class="text-3xl font-bold text-red-600 mt-1" id="total-expenses">₱<?php echo number_format($total_expenses, 2); ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">This month</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Net Profit</p>
                    <p class="text-3xl font-bold text-blue-600 mt-1" id="net-profit">₱<?php echo number_format($net_profit, 2); ?></p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">This month</p>
                </div>

                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <p class="text-sm text-gray-500 font-medium dark:text-gray-400">Profit Margin</p>
                    <p class="text-3xl font-bold text-purple-600 mt-1" id="profit-margin"><?php echo number_format($profit_margin, 1); ?>%</p>
                    <p class="text-xs text-gray-400 mt-1 dark:text-gray-500">This month</p>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Revenue Breakdown</h3>
                    <div class="h-80">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Expense Categories</h3>
                    <div class="h-80">
                        <canvas id="expenseChart"></canvas>
                    </div>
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

        const isDarkMode = document.documentElement.classList.contains('dark');
        const legendColor = isDarkMode ? '#E5E7EB' : '#374151';

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($revenue_labels); ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?php echo json_encode($revenue_data); ?>,
                    backgroundColor: ['#10B981', '#3B82F6', '#F59E0B', '#8B5CF6', '#EC4899'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // Expense Chart
        const expenseCtx = document.getElementById('expenseChart').getContext('2d');
        new Chart(expenseCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($expense_labels); ?>,
                datasets: [{
                    label: 'Expenses',
                    data: <?php echo json_encode($expense_data); ?>,
                    backgroundColor: ['#EF4444', '#F97316', '#FBBF24', '#22C55E', '#3B82F6', '#6366F1', '#8B5CF6'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        document.addEventListener('themeChanged', (e) => {
            const isDarkModeUpdate = e.detail.theme === 'dark';
            const newLegendColor = isDarkModeUpdate ? '#E5E7EB' : '#374151';

            if (revenueChart) {
                revenueChart.options.plugins.legend.labels.color = newLegendColor;
                revenueChart.update();
            }
            if (expenseChart) {
                expenseChart.options.plugins.legend.labels.color = newLegendColor;
                expenseChart.update();
            }
        });
    </script>

    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>