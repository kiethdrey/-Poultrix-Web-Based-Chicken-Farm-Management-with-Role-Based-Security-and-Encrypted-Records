<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2, 3, 4]);
require_once __DIR__ . '/../../../config.php';

// --- DATA FETCHING ---

// --- Flock Status ---
$flock_count_result = $conn->query("SELECT COUNT(FlockID) as active_flocks FROM FLOCK WHERE IsActive = TRUE");
$active_flocks = ($flock_count_result && $flock_count_result->num_rows > 0) ? $flock_count_result->fetch_assoc()['active_flocks'] : 0;

$total_birds_result = $conn->query("SELECT SUM(Quantity) as total_birds FROM FLOCK WHERE IsActive = TRUE");
$total_birds = ($total_birds_result && $total_birds_result->num_rows > 0) ? $total_birds_result->fetch_assoc()['total_birds'] : 0;
// Placeholder for change, logic for this would require historical data.
$birds_change_text = "";

// --- Inventory Levels ---
$inventory_status_result = $conn->query("SELECT
    (SUM(CASE WHEN Status = 'In Stock' THEN 1 ELSE 0 END) / COUNT(InventoryID)) * 100 as in_stock_percentage,
    SUM(CASE WHEN Status = 'Low Stock' THEN 1 ELSE 0 END) as low_stock_items
    FROM INVENTORY");
$inventory_stats = ($inventory_status_result && $inventory_status_result->num_rows > 0) ? $inventory_status_result->fetch_assoc() : ['in_stock_percentage' => 0, 'low_stock_items' => 0];
$in_stock_percentage = round($inventory_stats['in_stock_percentage']);
$low_stock_items = $inventory_stats['low_stock_items'];
$low_stock_alert_text = $low_stock_items > 0 ? "<span class='text-red-500'>{$low_stock_items} items are low</span>" : "<span class='text-green-500'>All items stocked</span>";

// --- Financial Overview & Inventory & Finance ---
// Calculate current month's revenue
$monthly_revenue_result = $conn->query("SELECT SUM(Amount) as total_revenue FROM SALES WHERE IsDeleted = 0 AND MONTH(SaleDate) = MONTH(CURRENT_DATE()) AND YEAR(SaleDate) = YEAR(CURRENT_DATE())");
$monthly_revenue = ($monthly_revenue_result && $monthly_revenue_result->num_rows > 0) ? $monthly_revenue_result->fetch_assoc()['total_revenue'] : 0;
$monthly_revenue = $monthly_revenue ?: 0;

// Calculate previous month's revenue
$prev_month_revenue_result = $conn->query("SELECT SUM(Amount) as total_revenue FROM SALES WHERE IsDeleted = 0 AND MONTH(SaleDate) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) AND YEAR(SaleDate) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)");
$prev_month_revenue = ($prev_month_revenue_result && $prev_month_revenue_result->num_rows > 0) ? $prev_month_revenue_result->fetch_assoc()['total_revenue'] : 0;
$prev_month_revenue = $prev_month_revenue ?: 0;

// Calculate and format the revenue change text
$revenue_change_text = "";
if ($prev_month_revenue > 0) {
    $change_percentage = (($monthly_revenue - $prev_month_revenue) / $prev_month_revenue) * 100;
    if ($change_percentage >= 0) {
        $revenue_change_text = sprintf(
            "<span class='text-green-500'>+%s%% vs last month</span>",
            number_format($change_percentage, 1)
        );
    } else {
        $revenue_change_text = sprintf(
            "<span class='text-red-500'>%s%% vs last month</span>",
            number_format($change_percentage, 1)
        );
    }
} elseif ($monthly_revenue > 0) {
    $revenue_change_text = "<span class='text-green-500'>New revenue</span>";
} else {
    $revenue_change_text = "<span class='text-gray-500'>No sales activity</span>";
}


// Calculate monthly expenses
$monthly_expenses_result = $conn->query("SELECT SUM(Amount) as total_expenses FROM EXPENSE WHERE IsDeleted = 0 AND MONTH(Date) = MONTH(CURRENT_DATE()) AND YEAR(Date) = YEAR(CURRENT_DATE())");
$monthly_expenses = ($monthly_expenses_result && $monthly_expenses_result->num_rows > 0) ? $monthly_expenses_result->fetch_assoc()['total_expenses'] : 0;
$monthly_expenses = $monthly_expenses ?: 0;

// Calculate net income
$monthly_net = $monthly_revenue - $monthly_expenses;

// --- Alerts & Issues ---
$recent_mortality_result = $conn->query("SELECT SUM(MortalityCount) as recent_deaths FROM PRODUCTION_RECORD WHERE Date >= CURDATE() - INTERVAL 7 DAY");
$recent_mortality = ($recent_mortality_result && $recent_mortality_result->num_rows > 0) ? $recent_mortality_result->fetch_assoc()['recent_deaths'] : 0;
$alert_count = $low_stock_items + ($recent_mortality > 5 ? 1 : 0); // Example alert logic
$alert_details_text = "";
if ($low_stock_items > 0) $alert_details_text .= "Low stock items. ";
if ($recent_mortality > 5) $alert_details_text .= "High mortality rate.";
if (empty($alert_details_text)) $alert_details_text = "No critical issues";


/// --- Production Trend ---
// --- Production Trend ---
$sql_14d = "
    SELECT
        DATE_FORMAT(date_list.date, '%Y-%m-%d') as label,
        COALESCE(SUM(pr.EggCount), 0) as value
    FROM (
        SELECT (CURDATE() - INTERVAL n.num DAY) as date
        FROM (
            SELECT 0 as num UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
            UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7
            UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11
            UNION ALL SELECT 12 UNION ALL SELECT 13
        ) n
    ) date_list
    LEFT JOIN
        PRODUCTION_RECORD pr ON date_list.date = pr.Date
    GROUP BY
        date_list.date
    ORDER BY
        date_list.date ASC
";
$production_result_14d = $conn->query($sql_14d);

$production_data_14d = [];
if ($production_result_14d) {
    while ($row = $production_result_14d->fetch_assoc()) {
        $production_data_14d[] = $row;
    }
}

$sql_7d = "
    SELECT
        DATE_FORMAT(date_list.date, '%Y-%m-%d') as label,
        COALESCE(SUM(pr.EggCount), 0) as value
    FROM (
        SELECT (CURDATE() - INTERVAL n.num DAY) as date
        FROM (
            SELECT 0 as num UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
            UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
        ) n
    ) date_list
    LEFT JOIN
        PRODUCTION_RECORD pr ON date_list.date = pr.Date
    GROUP BY
        date_list.date
    ORDER BY
        date_list.date ASC
";
$production_result_7d = $conn->query($sql_7d);

// This is the block that was missing/corrupted
$production_data_7d = [];
if ($production_result_7d) {
    while($row = $production_result_7d->fetch_assoc()) {
        $production_data_7d[] = $row;
    }
}

// --- Inventory & Finance Details ---
$layer_feed_result = $conn->query("SELECT Quantity FROM INVENTORY WHERE ItemName LIKE '%Layer Feed%' LIMIT 1");
$layer_feed_kg = ($layer_feed_result && $layer_feed_result->num_rows > 0) ? $layer_feed_result->fetch_assoc()['Quantity'] : 0;

$medicine_result = $conn->query("SELECT SUM(Quantity) as total_medicine FROM INVENTORY WHERE Category = 'Medication'");
$medicine_units = ($medicine_result && $medicine_result->num_rows > 0) ? $medicine_result->fetch_assoc()['total_medicine'] : 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Poultrix - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">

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
    <script>
        // Apply dark mode on page load
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        main::-webkit-scrollbar { width: 8px; }
        main::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        main::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
        main::-webkit-scrollbar-thumb:hover { background: #555; }
        
        /* --- ADDED: Dark mode scrollbar styles --- */
        .dark main::-webkit-scrollbar-track { background: #374151; } /* gray-700 */
        .dark main::-webkit-scrollbar-thumb { background: #6b7280; } /* gray-500 */
        .dark main::-webkit-scrollbar-thumb:hover { background: #9ca3af; } /* gray-400 */
        /* --- END OF ADDITION --- */
    </style>
</head>
<body class="bg-[#F9FAFB] text-gray-800 flex antialiased dark:bg-gray-800 dark:text-gray-200">

    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>

    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
                <p class="text-gray-500 mt-1 dark:text-gray-400">Overview of your farm operations</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-6">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-600 dark:text-gray-400">Flock Status</h3>
                    <p class="text-3xl font-bold mt-2 text-gray-900 dark:text-gray-100"><span><?php echo $active_flocks; ?></span> Active</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400"><span><?php echo number_format($total_birds); ?></span> total birds</p>
                    <p class="text-sm text-gray-500 font-medium mt-1 dark:text-gray-400"><?php echo $birds_change_text; ?></p>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-600 dark:text-gray-400">Inventory Levels</h3>
                    <p class="text-3xl font-bold mt-2 text-gray-900 dark:text-gray-100"><span><?php echo $in_stock_percentage; ?></span>%</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Stock capacity</p>
                    <p class="text-sm text-gray-500 font-medium mt-1 dark:text-gray-400"><?php echo $low_stock_alert_text; ?></p>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-600 dark:text-gray-400">Financial Overview</h3>
                    <p class="text-3xl font-bold mt-2 text-gray-900 dark:text-gray-100">₱<?php echo number_format($monthly_revenue, 2); ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Monthly revenue</p>
                    <p class="text-sm text-gray-500 font-medium mt-1"><?php echo $revenue_change_text; ?></p>
                </div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-600 dark:text-gray-400">Alerts & Issues</h3>
                    <p class="text-3xl font-bold mt-2 text-gray-900 dark:text-gray-100"><?php echo $alert_count; ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Require attention</p>
                    <p class="text-sm text-gray-500 font-medium mt-1 dark:text-gray-400"><?php echo $alert_details_text; ?></p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
                <div class="lg:col-span-2 bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">Production Trend</h3>
                            <p id="chart-subtitle" class="text-sm text-gray-500 dark:text-gray-400">Eggs (last 14 days)</p>
                        </div>
                        <div class="flex gap-1 bg-gray-100 p-1 rounded-lg dark:bg-gray-800">
                            <button id="btn-7d" class="px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors">7d</button>
                            <button id="btn-14d" class="bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors">14d</button>
                        </div>
                    </div>
                    <div class="mt-4 h-64">
                       <canvas id="eggProductionChart"></canvas>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">Inventory & Finance</h3>
                    <div class="mt-4 space-y-4">
                        <div class="flex justify-between p-3 bg-green-50 rounded-lg dark:bg-gray-800">
                            <div><p class="text-sm text-gray-700 dark:text-gray-400">Layer Feed</p><p class="font-bold text-gray-900 dark:text-gray-100"><span><?php echo number_format($layer_feed_kg); ?></span> kg</p></div>
                            <span class="text-xs font-bold text-green-800 bg-green-200 px-2 py-1 rounded-md self-center dark:text-green-300 dark:bg-green-900/50">Status: Good</span>
                        </div>
                        <div class="flex justify-between p-3 bg-blue-50 rounded-lg dark:bg-gray-800">
                            <div><p class="text-sm text-gray-700 dark:text-gray-400">Medicine</p><p class="font-bold text-gray-900 dark:text-gray-100"><span><?php echo number_format($medicine_units); ?></span> units</p></div>
                            <span class="text-xs font-bold text-blue-800 bg-blue-200 px-2 py-1 rounded-md self-center dark:text-blue-300 dark:bg-blue-900/50">Status: OK</span>
                        </div>
                        <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                            <p class="text-sm font-medium mb-2 text-gray-700 dark:text-gray-300">This Month</p>
                            <div class="space-y-2 text-sm dark:text-gray-300">
                                <div class="flex justify-between"><span>Sales</span><strong class="text-gray-900 dark:text-gray-100">₱<?php echo number_format($monthly_revenue, 2); ?></strong></div>
                                <div class="flex justify-between"><span>Expenses</span><strong class="text-gray-900 dark:text-gray-100">₱<?php echo number_format($monthly_expenses, 2); ?></strong></div>
                                <div class="flex justify-between border-t border-gray-200 dark:border-gray-700 pt-2 mt-2"><span class="font-semibold text-gray-900 dark:text-gray-100">Net</span><strong class="<?php echo ($monthly_net >= 0) ? 'text-green-600 dark:text-green-500' : 'text-red-600 dark:text-red-500'; ?>">₱<?php echo number_format($monthly_net, 2); ?></strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- THIS SCRIPT NOW REQUIRES app.js to be loaded ---
        // Chart logic
        const btn7d = document.getElementById('btn-7d');
        const btn14d = document.getElementById('btn-14d');
        const chartSubtitle = document.getElementById('chart-subtitle');
        const ctx = document.getElementById('eggProductionChart').getContext('2d');
        let productionChart;

        // Data from PHP
        const productionData14d = <?php echo json_encode($production_data_14d); ?>;
        const productionData7d = <?php echo json_encode($production_data_7d); ?>;

        const chartData = {
            '14d': {
                labels: productionData14d.map(d => new Date(d.label).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
                data: productionData14d.map(d => d.value)
            },
            '7d': {
                labels: productionData7d.map(d => new Date(d.label).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
                data: productionData7d.map(d => d.value)
            }
        };

        function updateChart(days) {
            // --- ADDED: Dark mode color detection ---
            const isDarkMode = document.documentElement.classList.contains('dark');
            const tickColor = isDarkMode ? 'rgba(255, 255, 255, 0.7)' : 'rgba(0, 0, 0, 0.7)';
            const gridColor = isDarkMode ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)';
            // --- END OF ADDITION ---

            const period = `${days}d`;
            const dataToShow = chartData[period].data;
            const labelsToShow = chartData[period].labels;
            
            if (chartSubtitle) chartSubtitle.textContent = `Eggs (last ${days} days)`;
            if (productionChart) productionChart.destroy();

            const gradient = ctx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
            gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

            productionChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labelsToShow,
                    datasets: [{
                        label: 'Eggs Produced', data: dataToShow,
                        borderColor: '#10B981', backgroundColor: gradient,
                        fill: true, tension: 0.4, borderWidth: 2,
                        pointRadius: 0, pointHoverRadius: 5,
                        pointBackgroundColor: '#10B981'
                    }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        // --- ADDED: Dark mode chart scales ---
                        y: { 
                            beginAtZero: true,
                            ticks: { color: tickColor },
                            grid: { color: gridColor }
                        },
                        x: { 
                            grid: { display: false },
                            ticks: { color: tickColor }
                        }
                        // --- END OF ADDITION ---
                    }
                }
            });
        }

        function updateButtons(activeButton) {
            if (!btn7d || !btn14d) return;

            const inactiveClasses = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors dark:text-gray-400 dark:hover:bg-gray-700';
            const activeClasses = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors dark:bg-gray-700 dark:text-gray-100';

            if (activeButton === '7d') {
                btn7d.className = activeClasses;
                btn14d.className = inactiveClasses;
            } else {
                btn14d.className = activeClasses;
                btn7d.className = inactiveClasses;
            }  
        }
        
        if (btn7d && btn14d) {
            btn7d.addEventListener('click', () => { updateChart(7); updateButtons('7d'); });
            btn14d.addEventListener('click', () => { updateChart(14); updateButtons('14d'); });
        }

        // Initial chart render
        if (document.getElementById('eggProductionChart')) {
            updateChart(14);
            updateButtons('14d');
        }

        // --- ADDED: Event listener to redraw chart on theme change ---
        document.addEventListener('themeChanged', () => {
            if (document.getElementById('eggProductionChart')) {
                // Find out which button is active to re-render the chart
                const is7dActive = btn7d.className.includes('font-semibold');
                updateChart(is7dActive ? 7 : 14);
                updateButtons(is7dActive ? '7d' : '14d'); // Re-apply button styles
            }
        });
        // --- END OF ADDITION ---
    });
    </script> 
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>