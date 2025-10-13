document.addEventListener('DOMContentLoaded', function() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const navbarPlaceholder = document.getElementById('navbar-container');
    
    // --- Define Component Paths (Adjust if your folder structure is different) ---
    const componentPaths = {
        sidebarFull: '/pages/templates/components/sidebar.html',
        sidebarHidden: '/pages/dashboard/sidebar-hidden.html',
        navbar: '/pages/templates/components/navbar.html',
    };

    // Function to load an HTML component into a placeholder
    function loadComponent(url, placeholder) {
        return fetch(url)
            .then(response => {
                if (!response.ok) throw new Error(`Component not found: ${url}`);
                return response.text();
            })
            .then(html => placeholder.innerHTML = html)
            .catch(error => console.error(error.message));
    }

    // Function to find the current page's link in the sidebar and highlight it
    function highlightActiveLink(sidebarState) {
        const currentPath = window.location.pathname;
        // Select links: full sidebar uses IDs, hidden sidebar uses 'title' attribute
        const navLinks = document.querySelectorAll(sidebarState === 'hidden' ? 'nav a[title]' : 'nav a[id^="nav-"]');

        navLinks.forEach(link => {
            // Normalize path to handle links that might be relative
            const linkPath = new URL(link.href, window.location.origin).pathname;
            
            // Define active classes
            const activeClasses = ['bg-green-100', 'text-green-700'];
            
            // Remove any existing active classes first to ensure only one is active
            link.classList.remove(...activeClasses, 'font-semibold', 'text-gray-600');
            
            // Add default text class
            if (!link.classList.contains('text-green-700')) {
                link.classList.add('text-gray-600');
            }

            if (currentPath === linkPath) {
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

        // Clear existing styles
        toggleBtn.classList.remove('bg-poultrix-green', 'text-white', 'border', 'border-gray-300', 'text-gray-600');

        if (sidebarState === 'hidden') {
            toggleBtn.innerHTML = `<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg> <span>Show menu</span>`;
            toggleBtn.classList.add('bg-green-600', 'text-white'); // Assuming 'bg-poultrix-green' is 'bg-green-600'
        } else {
            toggleBtn.innerHTML = `<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg> <span>Hide menu</span>`;
            toggleBtn.classList.add('border', 'border-gray-300', 'text-gray-600');
        }
    }
    
    // Main function to render the entire page layout
    async function renderLayout() {
        // 1. Get current state from session storage
        const sidebarState = sessionStorage.getItem('sidebarState') || 'shown';
        // Remove 'Poultrix - ' for a cleaner navbar title
        const pageTitle = document.title.replace('Poultrix - ', '') || 'Dashboard';
        const userRole = sessionStorage.getItem("userRole") || "Farm Worker";
        // Set userRole for demonstration if not set
        if (!sessionStorage.getItem("userRole")) {
             sessionStorage.setItem("userRole", "Farm Owner");
        }


        // 2. Load the universal navbar
        // Ensure the navbar component exists before continuing
        try {
            await loadComponent(componentPaths.navbar, navbarPlaceholder);
            // Wait for DOM update before selecting elements
            setTimeout(() => {
                const titleEl = document.getElementById('page-title');
                const roleEl = document.getElementById('user-role');
                if (titleEl) titleEl.textContent = pageTitle;
                if (roleEl) roleEl.textContent = `Role: ${userRole}`;
                updateNavbarButton(sidebarState);
            }, 0);
        } catch (error) {
            console.error("Failed to load Navbar:", error);
            // Stop execution if navbar fails to load as layout won't work correctly
            return; 
        }


        // 3. Load the correct sidebar based on the state
        const sidebarUrl = sidebarState === 'hidden' ? componentPaths.sidebarHidden : componentPaths.sidebarFull;
        try {
            await loadComponent(sidebarUrl, sidebarPlaceholder);
        } catch (error) {
            console.error("Failed to load Sidebar:", error);
            return; 
        }
        
        // 4. Highlight the active link in the newly loaded sidebar
        setTimeout(() => highlightActiveLink(sidebarState), 50); // Small delay to ensure DOM is ready
    }

    // Event listener for the toggle button
    document.addEventListener('click', function(event) {
        // Check if the click was on the button or one of its descendants
        const toggleButton = event.target.closest('#toggle-menu-btn');
        if (toggleButton) {
            const currentState = sessionStorage.getItem('sidebarState') || 'shown';
            const newState = currentState === 'shown' ? 'hidden' : 'shown';
            sessionStorage.setItem('sidebarState', newState);
            renderLayout(); // Re-render the entire layout
        }
    });

    // Initial page load
    renderLayout();
});