document.addEventListener('DOMContentLoaded', function() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const navbarPlaceholder = document.getElementById('navbar-container');
    const mainContent = document.getElementById('main-content');
    
    // Updated paths for PHP components
    const componentPaths = {
        sidebar: '/Poultrix/assets/components_main/sidebar.php',
        navbar: '/Poultrix/assets/components_main/header.php', // renamed for clarity
    };

    async function loadComponent(url, placeholder) {
        try {
            const response = await fetch(url, { cache: 'no-store' }); // avoid caching issues
            if (!response.ok) throw new Error(`Component not found (status: ${response.status}) at ${url}`);
            const html = await response.text();
            if (placeholder) placeholder.innerHTML = html;
        } catch (error) {
            console.error(`Load Component Error:`, error.message);
            if (placeholder) {
                placeholder.innerHTML = `
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4" role="alert">
                        <p><b>Error:</b> Could not load component. Please check file paths.</p>
                    </div>`;
            }
        }
    }

    function highlightActiveSidebarLink() {
        if (!sidebarPlaceholder) return;
        const currentPath = window.location.pathname; 
        const navLinks = sidebarPlaceholder.querySelectorAll('nav a');

        navLinks.forEach(link => {
            const linkPath = new URL(link.href, window.location.origin).pathname;
            const linkFolder = linkPath.split('/')[3] || '';
            const currentFolder = currentPath.split('/')[3] || '';

            link.classList.remove('bg-green-200', 'text-green-800', 'font-semibold');
            link.classList.add('text-gray-600', 'hover:bg-green-100');

            if (linkFolder && linkFolder === currentFolder) {
                link.classList.add('bg-green-200', 'text-green-800', 'font-semibold');
                link.classList.remove('text-gray-600', 'hover:bg-green-100');
            }
        });
    }

    // --- THIS IS THE UPDATED FUNCTION ---
    function handleSidebarToggle() {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggle-menu-btn');
        if (!sidebar || !toggleBtn || !mainContent) {
            // Your existing retry logic is good for when components load async
            setTimeout(handleSidebarToggle, 50);
            return;
        }

        const toggleBtnText = toggleBtn.querySelector('span');

        const applyState = (state) => {
            if (state === 'hidden') {
                sidebar.classList.add('-translate-x-full');
                mainContent.classList.remove('ml-64');
                mainContent.classList.add('ml-0'); // Use Tailwind class for consistency
                if (toggleBtnText) toggleBtnText.textContent = 'Show menu';
            } else { // 'shown'
                sidebar.classList.remove('-translate-x-full');
                mainContent.classList.remove('ml-0');
                mainContent.classList.add('ml-64'); // Use Tailwind class
                if (toggleBtnText) toggleBtnText.textContent = 'Hide menu';
            }
        };

        const savedState = sessionStorage.getItem('sidebarState') || 'shown';
        applyState(savedState);
        
        // Add animations *after* the initial state is set to prevent a flash on page load
        setTimeout(() => {
            sidebar.classList.add('transition-transform', 'duration-300', 'ease-in-out');
            mainContent.classList.add('transition-all', 'duration-300', 'ease-in-out');
        }, 0);


        toggleBtn.addEventListener('click', () => {
            const isHidden = sidebar.classList.contains('-translate-x-full');
            const newState = isHidden ? 'shown' : 'hidden';
            sessionStorage.setItem('sidebarState', newState);
            applyState(newState);
        });
    }

    function handleLogout() {
        // Using event delegation on the document ensures buttons are found even if loaded late
        document.body.addEventListener('click', (event) => {
            // Find if the clicked element or its parent is a logout button
            const logoutButton = event.target.closest('#logout-btn-sidebar, #logout-btn-navbar');
            
            if (logoutButton) {
                event.preventDefault(); // Stop the link from navigating immediately
                console.log("Logging out...");
                sessionStorage.clear();
                localStorage.clear();
                // Redirect to the actual logout script
                window.location.href = "/Poultrix/assets/pages/auth/logout.php";
            }
        });
    }

function handleThemeToggle() {
        const themeToggleBtn = document.getElementById('theme-toggle-btn');
        const darkIcon = document.getElementById('theme-toggle-dark-icon');
        const lightIcon = document.getElementById('theme-toggle-light-icon');

        if (!themeToggleBtn || !darkIcon || !lightIcon) {
            setTimeout(handleThemeToggle, 50); 
            return;
        }

        const applyTheme = (theme) => {
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
                darkIcon.classList.add('hidden');
                lightIcon.classList.remove('hidden');
            } else {
                document.documentElement.classList.remove('dark');
                darkIcon.classList.remove('hidden');
                lightIcon.classList.add('hidden');
            }
        };

        let savedTheme = localStorage.getItem('theme');
        if (!savedTheme) {
             savedTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }

        applyTheme(savedTheme);

        themeToggleBtn.addEventListener('click', () => {
            let newTheme;
            if (document.documentElement.classList.contains('dark')) {
                newTheme = 'light';
            } else {
                newTheme = 'dark';
            }
            localStorage.setItem('theme', newTheme);
            applyTheme(newTheme);
        });
    }

    async function initializeLayout() {
        await Promise.all([
            loadComponent(componentPaths.sidebar, sidebarPlaceholder),
            loadComponent(componentPaths.navbar, navbarPlaceholder)
        ]);
        
        highlightActiveSidebarLink();
        handleSidebarToggle(); 
        handleLogout();
        handleThemeToggle();
        
        const pageTitleEl = document.getElementById('page-title');
        if (pageTitleEl) {
            pageTitleEl.textContent = document.title.replace('Poultrix - ', '');
        }
    }

    initializeLayout();
});