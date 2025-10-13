export function initializeNavbar() {
    const navbarPlaceholder = document.getElementById('navbar-container');
    const navbarPath = '/pages/templates/components/navbar.html';

    // Function to load the navbar component
    function loadNavbar() {
        return fetch(navbarPath)
            .then(response => {
                if (!response.ok) throw new Error(`Navbar not found: ${navbarPath}`);
                return response.text();
            })
            .then(html => {
                navbarPlaceholder.innerHTML = html;
            });
    }

    // Function to update the navbar's content and button state
    async function updateNavbar() {
        await loadNavbar(); // Wait for navbar HTML to load

        const pageTitle = document.title.split(' - ')[1] || 'Dashboard';
        const userRole = sessionStorage.getItem("userRole") || "Farm Worker";
        const sidebarState = sessionStorage.getItem('sidebarState') || 'shown';
        
        document.getElementById('page-title').textContent = pageTitle;
        document.getElementById('user-role').textContent = `Role: ${userRole}`;

        const toggleBtn = document.getElementById('toggle-menu-btn');
        if (!toggleBtn) return;

        if (sidebarState === 'hidden') {
            toggleBtn.innerHTML = `<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg> <span>Show menu</span>`;
            toggleBtn.classList.add('bg-poultrix-green', 'text-white');
            toggleBtn.classList.remove('border', 'border-gray-300', 'text-gray-600');
        } else {
            toggleBtn.innerHTML = `<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg> <span>Hide menu</span>`;
            toggleBtn.classList.remove('bg-poultrix-green', 'text-white');
            toggleBtn.classList.add('border', 'border-gray-300', 'text-gray-600');
        }
    }

    // Initial load
    updateNavbar();

    // Return the update function so appConfig.js can call it
    return { updateNavbar };
}