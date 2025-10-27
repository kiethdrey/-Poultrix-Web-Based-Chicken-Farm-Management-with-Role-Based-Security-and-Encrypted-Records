            });

@@ -297,11 +265,11 @@ $medicine_units = ($medicine_result && $medicine_result->num_rows > 0) ? $medici
        function updateButtons(activeButton) {
            if (!btn7d || !btn14d) return;
            if (activeButton === '7d') {
                btn7d.className = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors dark:bg-gray-700 dark:text-gray-100';
                btn14d.className = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors dark:text-gray-400 dark:hover:bg-gray-700';
                btn7d.className = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors';
                btn14d.className = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors';
            } else {
                btn14d.className = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors dark:bg-gray-700 dark:text-gray-100';
                btn7d.className = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors dark:text-gray-400 dark:hover:bg-gray-700';
                btn14d.className = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors';
                btn7d.className = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors';
            }
        }
        

@@ -315,14 +283,6 @@ $medicine_units = ($medicine_result && $medicine_result->num_rows > 0) ? $medici
            updateChart(14);
            updateButtons('14d');
        }

        document.addEventListener('themeChanged', () => {
            if (document.getElementById('eggProductionChart')) {
                const is7dActive = btn7d.className.includes('bg-white');
                updateChart(is7dActive ? 7 : 14);
            }
        });

    });
    </script> 
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>

</body>
</html>