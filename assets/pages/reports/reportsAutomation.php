<?php
//session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
check_permission([1, 2]); // Admin and Farm Manager
require_once __DIR__ . '/../../../config.php';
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
              'status-active': '#10B981', // poultrix-green
              'status-running': '#3B82F6', // blue-500
              'status-deleted': '#EF4444', // red-500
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
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Reports & Analytics</h1>
                    <p class="text-gray-500 mt-1 dark:text-gray-400">Generate and view farm performance reports</p>
                </div>
                <div class="flex gap-3 items-center">
                    <select onchange="console.log('Action: Changed Report Period')" class="text-sm border border-gray-300 rounded-lg bg-gray-50 px-3 py-2 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                        <option>Monthly</option>
                        <option>Weekly</option>
                        <option>Quarterly</option>
                        <option>Yearly</option>
                    </select>
                    <button onclick="console.log('Action: Generate Report')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        📊 Generate Report
                    </button>
                </div>
            </div>

            <div class="mt-4 border-b border-gray-200 dark:border-gray-700">
                <nav class="flex gap-6 -mb-px">
                    <a href="reportsOverview.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm">Overview</a>
                    <a href="reportsProduction.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm">Production</a>
                    <a href="reportsFinancial.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm">Financial</a>
                    <a href="reportsHealth.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm">Health</a>
                    <a href="reportsArchived.php" class="py-4 px-1 border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 text-sm">Archived</a>
                    <a href="reportsAutomation.php" class="py-4 px-1 border-b-2 border-poultrix-green text-poultrix-green font-semibold text-sm">Automation</a>
                </nav>
            </div>

            <div class="mt-6 bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                <div class="flex justify-between items-center border-b border-gray-100 pb-4 mb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                       <div class="text-2xl text-gray-600 dark:border-gray-600">⚙️</div>
                       <div>
                            <h4 class="text-xl font-semibold text-gray-900 dark:border-gray-100">Automation Status</h4>
                            <p class="text-xs text-gray-500 dark:border-gray-400">Last run: 2024-01-15 02:00</p>
                       </div>
                    </div>
                    <button onclick="console.log('Action: Manual Automation Run')" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                        ▶ Run Now
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-6">
                    <div class="bg-green-50 p-4 rounded-lg flex flex-col justify-between h-24 dark:bg-gray-900 dark:border-gray-800">
                        <div class="text-2xl text-status-active dark:text-green-400">🕐</div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Auto Archive</p>
                        <p class="text-lg font-bold text-status-active dark:text-green-400">Active</p>
                    </div>

                    <div class="bg-red-50 p-4 rounded-lg flex flex-col justify-between h-24 dark:bg-gray-900 dark:border-gray-800">
                        <div class="text-2xl text-status-deleted dark:text-green-400">🗑️</div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Auto Delete</p>
                        <p class="text-lg font-bold text-status-deleted dark:text-green-400">Active</p>
                    </div>

                    <div class="bg-blue-50 p-4 rounded-lg flex flex-col justify-between h-24 dark:bg-gray-900 dark:border-gray-800">
                        <div class="text-2xl text-status-running dark:text-green-400">⚙️</div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Scheduled Cleanup</p>
                        <p class="text-lg font-bold text-status-running dark:text-green-400">Daily 2:00 AM</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">

                <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm space-y-4 dark:bg-gray-900 dark:border-gray-700">
                    <h4 class="text-xl font-semibold text-gray-800 dark:text-gray-100">Archive Settings</h4>
                    
                    <div class="border-b border-gray-100 pb-4 dark:border-gray-800">
                        <div class="flex justify-between items-center mb-3">
                            <div>
                                <p class="font-medium text-gray-700 dark:text-gray-200">Auto-Archive Reports</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Automatically archive old reports</p>
                            </div>
                            <button onclick="this.textContent = this.textContent === 'ON' ? 'OFF' : 'ON'; console.log('Action: Toggle Auto-Archive')" class="px-4 py-1 text-xs font-semibold rounded-full bg-poultrix-green text-white transition-colors">ON</button>
                        </div>
                        
                        <div class="flex items-center gap-3">
                            <label class="text-sm text-gray-600 dark:text-gray-300">Archive reports older than:</label>
                            <select onchange="console.log('Action: Changed Archive period')" class="select-input text-sm border border-gray-300 rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                <option>90 days</option>
                                <option>60 days</option>
                                <option>30 days</option>
                                <option>180 days</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-4">
                        <div class="flex justify-between items-center mb-3">
                            <div>
                                <p class="font-medium text-gray-700 dark:text-gray-200">Auto-Delete Archived</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Permanently delete old archived reports</p>
                            </div>
                            <button onclick="this.textContent = this.textContent === 'ON' ? 'OFF' : 'ON'; console.log('Action: Toggle Auto-Delete')" class="px-4 py-1 text-xs font-semibold rounded-full bg-poultrix-green text-white transition-colors">ON</button>
                        </div>
                        
                        <div class="flex items-center gap-3">
                            <label class="text-sm text-gray-600 dark:text-gray-300">Delete archived reports after:</label>
                            <select onchange="console.log('Action: Changed Delete period')" class="select-input text-sm border border-gray-300 rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                <option>6 months</option>
                                <option>3 months</option>
                                <option>12 months</option>
                                <option>24 months</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-6">
                    <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                        <h4 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Scheduled Cleanup</h4>
                        
                        <div class="border-b border-gray-100 pb-4 dark:border-gray-800">
                            <div class="flex justify-between items-center mb-3">
                                <div>
                                    <p class="font-medium text-gray-700 dark:text-gray-200">Daily Cleanup Schedule</p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Run automated tasks at scheduled time</p>
                                </div>
                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-poultrix-green text-white">ENABLED</span>
                            </div>
                            
                            <div class="flex items-center gap-3">
                                <label class="text-sm text-gray-600 dark:text-gray-300">Cleanup time:</label>
                                <select onchange="console.log('Action: Changed Cleanup Time')" class="select-input text-sm border border-gray-300 rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                    <option>2:00 AM</option>
                                    <option>1:00 AM</option>
                                    <option>3:00 AM</option>
                                    <option>4:00 AM</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-xl p-6 shadow-sm dark:bg-gray-900 dark:border-gray-700">
                        <h4 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Recent Automation Activity</h4>
                        
                        <div class="space-y-3">
                            <div class="flex justify-between items-start text-sm">
                                <div class="flex items-start gap-3">
                                    <div class="text-xl text-poultrix-green pt-0.5">📦</div>
                                    <div>
                                        <p class="font-medium text-gray-800 dark:text-gray-100">Auto-archived 2 reports</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Reports older than 90 days moved to archive</p>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-400 dark:text-gray-500">Today 2:00 AM</span>
                            </div>

                            <div class="flex justify-between items-start text-sm">
                                <div class="flex items-start gap-3">
                                    <div class="text-xl text-status-deleted pt-0.5">🗑️</div>
                                    <div>
                                        <p class="font-medium text-gray-800 dark:text-gray-100">Auto-deleted 1 archived report</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Q2 2023 Financial Analysis permanently removed</p>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-400 dark:text-gray-500">Yesterday 2:00 AM</span>
                            </div>

                            <div class="flex justify-between items-start text-sm">
                                <div class="flex items-start gap-3">
                                    <div class="text-xl text-status-running pt-0.5">⚙️</div>
                                    <div>
                                        <p class="font-medium text-gray-800 dark:text-gray-100">Cleanup completed successfully</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">All automation tasks finished without errors</p>
                                    </div>
                                </div>
                                <span class="text-xs text-gray-400 dark:text-gray-500">Jan 15 2:00 AM</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="/assets/main_js/app.js"></script>
</body>
</html>