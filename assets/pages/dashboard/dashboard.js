document.addEventListener('DOMContentLoaded', function() {
    // This script runs AFTER the main app.js has loaded the layout.
    // It only contains logic specific to the dashboard page.

    // --- INITIAL DASHBOARD DATA ---
    const initialData = {
        flockCount: '--', totalBirds: '--', birdsChange: '--',
        inventoryLevel: '--', lowStockAlert: '--',
        monthlyRevenue: '₱--', revenueChange: '--',
        alertCount: '--', alertDetails: '--',
        layerFeedKg: '--', medicineUnits: '--',
        monthlySales: '₱--', monthlyExpenses: '₱--', monthlyNet: '₱--',
    };

    function populateDashboard(data) {
        for (const key in data) {
            const elementId = key.replace(/([A-Z])/g, "-$1").toLowerCase();
            const element = document.getElementById(elementId);
            if (element) element.textContent = data[key];
        }
        // This part needs to wait for the sidebar to be loaded by app.js, so we add a small delay.
        setTimeout(() => {
            const quickFeed = document.querySelector('#sidebar-placeholder #quick-layer-feed');
            const quickMeds = document.querySelector('#sidebar-placeholder #quick-med-supplies');
            if(quickFeed) quickFeed.textContent = `${data.layerFeedKg} kg`;
            if(quickMeds) quickMeds.textContent = `${data.medicineUnits} u`;
        }, 100); // 100ms delay to ensure sidebar exists
    }

    // --- CHART LOGIC ---
    const btn7d = document.getElementById('btn-7d');
    const btn14d = document.getElementById('btn-14d');
    const chartSubtitle = document.getElementById('chart-subtitle');
    const ctx = document.getElementById('eggProductionChart').getContext('2d');
    let productionChart;

    const data14d = Array(14).fill(0);
    const labels14d = Array.from({length: 14}, (_, i) => `Day ${i + 1}`);

    function updateChart(days) {
        const dataToShow = data14d.slice(-days);
        const labelsToShow = labels14d.slice(-days);
        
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
                    y: { beginAtZero: true, max: 100 },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    function updateButtons(activeButton) {
        if (!btn7d || !btn14d) return;
        if (activeButton === '7d') {
            btn7d.className = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors';
            btn14d.className = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors';
        } else {
            btn14d.className = 'bg-white shadow-sm rounded-md px-2 py-0.5 text-sm font-semibold text-gray-800 transition-colors';
            btn7d.className = 'px-2 py-0.5 rounded-md text-sm text-gray-600 hover:bg-gray-200 transition-colors';
        }
    }
    
    if (btn7d && btn14d) {
        btn7d.addEventListener('click', () => { updateChart(7); updateButtons('7d'); });
        btn14d.addEventListener('click', () => { updateChart(14); updateButtons('14d'); });
    }

    // --- INITIALIZE DASHBOARD ON PAGE LOAD ---
    populateDashboard(initialData);
    updateChart(14);
    updateButtons('14d');
});
