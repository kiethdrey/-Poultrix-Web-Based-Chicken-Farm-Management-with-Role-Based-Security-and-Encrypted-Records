document.addEventListener('DOMContentLoaded', function() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const navbarPlaceholder = document.getElementById('navbar-container');
    
    // --- Define Component Paths: Files inside the /dashboard folder ---
    const componentPaths = {
        sidebarFull: './sidebar.html', // Now loads from /dashboard/sidebar.html
        sidebarHidden: './sidebar-hidden.html', // Now loads from /dashboard/sidebar-hidden.html
        navbar: './navbar.html', // Now loads from /dashboard/navbar.html
    };

    // Function to load an HTML component into a placeholder
    function loadComponent(url, placeholder) {
        return fetch(url)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Component not found (404/500): ${url}`);
                }
                return response.text();
            })
            .then(html => placeholder.innerHTML = html)
            .catch(error => console.error("Load Component Error:", error.message));
    }

    // Function to find the current page's link in the sidebar and highlight it
    function highlightActiveLink(sidebarState) {
        const currentPath = window.location.pathname;
        const navLinks = document.querySelectorAll(sidebarState === 'hidden' ? 'nav a[title]' : 'nav a[id^="nav-"]');

        navLinks.forEach(link => {
            // Get the link path, cleaning up any leading / for comparison
            const linkPath = new URL(link.href, window.location.origin).pathname;
            
            const activeClasses = ['bg-green-100', 'text-green-700'];
            
            // Cleanup existing classes and set default color
            link.classList.remove(...activeClasses, 'font-semibold', 'text-gray-600');
            link.classList.add('text-gray-600');

            // Check if the current page path ends with the link path (allows matching subfolders)
            if (currentPath.endsWith(linkPath) || currentPath.endsWith(linkPath.replace('/dashboard/', '/'))) {
                link.classList.add(...activeClasses);
                link.classList.remove('text-gray-600');
                if (sidebarState === 'shown') {
                    link.classList.add('font-semibold');
                }
            }
        });
    }

    // Function to update the "Hide/Show menu" button's appearance
    function updateNavbarButton(sidebarState) {
        const toggleBtn = document.getElementById('toggle-menu-btn');
        if (!toggleBtn) return;

        toggleBtn.classList.remove('bg-green-600', 'text-white', 'border', 'border-gray-300', 'text-gray-600');

        if (sidebarState === 'hidden') {
            toggleBtn.innerHTML = `<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg> <span>Show menu</span>`;
            toggleBtn.classList.add('bg-green-600', 'text-white');
        } else {
            toggleBtn.innerHTML = `<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg> <span>Hide menu</span>`;
            toggleBtn.classList.add('border', 'border-gray-300', 'text-gray-600');
        }
    }
    
    // Main function to render the entire page layout
    async function renderLayout() {
        const sidebarState = sessionStorage.getItem('sidebarState') || 'shown';
        // Extracts the title after 'Poultrix - '
        const pageTitle = document.title.replace('Poultrix - ', '') || 'Dashboard';
        const userRole = sessionStorage.getItem("userRole") || "Farm Worker";
        if (!sessionStorage.getItem("userRole")) sessionStorage.setItem("userRole", "Farm Owner");

        // 1. Load Navbar
        await loadComponent(componentPaths.navbar, navbarPlaceholder);
        
        // 2. Update Navbar elements
        const titleEl = document.getElementById('page-title');
        const roleEl = document.getElementById('user-role');
        if (titleEl) titleEl.textContent = pageTitle;
        if (roleEl) roleEl.textContent = `Role: ${userRole}`;
        updateNavbarButton(sidebarState);

        // 3. Load the correct sidebar
        const sidebarUrl = sidebarState === 'hidden' ? componentPaths.sidebarHidden : componentPaths.sidebarFull;
        await loadComponent(sidebarUrl, sidebarPlaceholder);
        
        // 4. Highlight the active link
        highlightActiveLink(sidebarState);
    }

    // Event listener for the toggle button
    document.addEventListener('click', function(event) {
        const toggleButton = event.target.closest('#toggle-menu-btn');
        if (toggleButton) {
            const currentState = sessionStorage.getItem('sidebarState') || 'shown';
            const newState = currentState === 'shown' ? 'hidden' : 'shown';
            sessionStorage.setItem('sidebarState', newState);
            // Force reload to apply the new state instantly via renderLayout
            window.location.reload(); 
        }
    });

    // Initial page load
    renderLayout();
});