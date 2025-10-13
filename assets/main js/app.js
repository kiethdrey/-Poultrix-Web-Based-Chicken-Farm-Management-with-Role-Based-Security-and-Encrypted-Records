document.addEventListener('DOMContentLoaded', function() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const navbarPlaceholder = document.getElementById('navbar-container');
    const mainContent = document.getElementById('main-content');

    // --- Define Component Paths using Absolute Paths from the Root ---
    // This allows the script to work from any page.
    const componentPaths = {
        sidebar: '/assets/components main/sidebar.html',
        navbar: '/assets/components main/navbar.html',
    };

    // Function to load an HTML component into a placeholder
    async function loadComponent(url, placeholder) {
        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error(`Component not found (status: ${response.status}) at ${url}`);
            const html = await response.text();
            placeholder.innerHTML = html;
        } catch (error) {
            console.error(`Load Component Error:`, error.message);
            placeholder.innerHTML = `<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 m-4" role="alert"><p><b>Error:</b> Could not load component from <code>${url}</code>. Please check file paths.</p></div>`;
        }
    }

    // Function to highlight the active link in the sidebar
    function highlightActiveSidebarLink() {
        // Use a small delay to ensure the sidebar content is loaded
        setTimeout(() => {
            if (!sidebarPlaceholder) return;
            const currentPath = window.location.pathname; // e.g., /assets/pages/dashboard/ownerDashboard.html
            const navLinks = sidebarPlaceholder.querySelectorAll('nav a');

            navLinks.forEach(link => {
                const linkPath = new URL(link.href, window.location.origin).pathname;
                
                // Reset styles
                link.classList.remove('bg-green-50', 'text-green-600', 'font-semibold');
                link.classList.add('text-gray-600', 'hover:bg-gray-100');

                // Check if the current page path matches the link path
                if (currentPath === linkPath) {
                    link.classList.add('bg-green-50', 'text-green-600', 'font-semibold');
                    link.classList.remove('text-gray-600', 'hover:bg-gray-100');
                }
            });
        }, 100); // 100ms delay is usually enough for local fetching
    }

    // Function to manage the sidebar's visibility
    function handleSidebarToggle() {
        // Use a small delay to ensure navbar is loaded
        setTimeout(() => {
            const sidebar = document.getElementById('sidebar'); // Query the actual element after injection
            const toggleBtn = document.getElementById('toggle-menu-btn');

            if (!sidebar || !toggleBtn || !mainContent) {
                console.error("Sidebar or toggle button not found. Retrying...");
                setTimeout(handleSidebarToggle, 200); // Retry if components aren't ready
                return;
            }
            const toggleBtnText = toggleBtn.querySelector('span');

            function applyState(state) {
                sidebar.classList.add('transition-transform', 'duration-300');
                mainContent.classList.add('transition-all', 'duration-300');
                if (state === 'hidden') {
                    sidebar.classList.add('-translate-x-full');
                    mainContent.style.marginLeft = '0';
                    toggleBtnText.textContent = 'Show menu';
                } else { // 'shown'
                    sidebar.classList.remove('-translate-x-full');
                    mainContent.style.marginLeft = '16rem'; // 256px which is w-64
                    toggleBtnText.textContent = 'Hide menu';
                }
            }
            const savedState = sessionStorage.getItem('sidebarState') || 'shown';
            applyState(savedState);

            toggleBtn.addEventListener('click', () => {
                const currentState = sessionStorage.getItem('sidebarState') || 'shown';
                const newState = currentState === 'shown' ? 'hidden' : 'shown';
                sessionStorage.setItem('sidebarState', newState);
                applyState(newState);
            });
        }, 100);
    }

    // Main function to initialize the layout
    async function initializeLayout() {
        await Promise.all([
            loadComponent(componentPaths.sidebar, sidebarPlaceholder),
            loadComponent(componentPaths.navbar, navbarPlaceholder)
        ]);
        
        highlightActiveSidebarLink();
        handleSidebarToggle();
        
        // Update the page title in the navbar
        setTimeout(() => {
            const pageTitleEl = document.getElementById('page-title');
            if (pageTitleEl) {
                pageTitleEl.textContent = document.title.replace('Poultrix - ', '');
            }
        }, 100);
    }

    initializeLayout();
});

