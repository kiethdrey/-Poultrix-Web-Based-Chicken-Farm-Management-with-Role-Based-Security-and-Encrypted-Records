document.addEventListener('DOMContentLoaded', function() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const navbarPlaceholder = document.getElementById('navbar-container');
    const mainContent = document.getElementById('main-content');
    
    const componentPaths = {
        sidebar: '/assets/components_main/sidebar.html',
        navbar: '/assets/components_main/navbar.html',
    };

    async function loadComponent(url, placeholder) {
        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error(`Component not found (status: ${response.status}) at ${url}`);
            const html = await response.text();
            if (placeholder) {
                placeholder.innerHTML = html;
            }
        } catch (error) {
            console.error(`Load Component Error:`, error.message);
            if (placeholder) {
                placeholder.innerHTML = `<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4" role="alert"><p><b>Error:</b> Could not load component. Please check file paths.</p></div>`;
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

    function handleSidebarToggle() {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggle-menu-btn');
        if (!sidebar || !toggleBtn || !mainContent) {
            setTimeout(handleSidebarToggle, 50); 
            return;
        }
        const toggleBtnText = toggleBtn.querySelector('span');

        function applyState(state, isInitial = false) {
            if (!isInitial) {
                sidebar.classList.add('transition-transform', 'duration-300');
                mainContent.classList.add('transition-all', 'duration-300');
            }
            if (state === 'hidden') {
                sidebar.classList.add('-translate-x-full');
                mainContent.style.marginLeft = '0';
                toggleBtnText.textContent = 'Show menu';
                toggleBtn.classList.remove('border-gray-300', 'text-gray-600', 'bg-white');
                toggleBtn.classList.add('bg-poultrix-green', 'text-white');
            } else { 
                sidebar.classList.remove('-translate-x-full');
                mainContent.style.marginLeft = '16rem'; 
                toggleBtnText.textContent = 'Hide menu';
                toggleBtn.classList.remove('bg-poultrix-green', 'text-white');
                toggleBtn.classList.add('border-gray-300', 'text-gray-600', 'bg-white');
            }
        }
        const savedState = sessionStorage.getItem('sidebarState') || 'shown';
        applyState(savedState, true);

        toggleBtn.addEventListener('click', () => {
            const newState = (sessionStorage.getItem('sidebarState') || 'shown') === 'shown' ? 'hidden' : 'shown';
            sessionStorage.setItem('sidebarState', newState);
            applyState(newState);
        });
    }

    function handleLogout() {
        const performLogout = () => {
            console.log("Logging out...");
            sessionStorage.clear(); 
            window.location.href = "/assets/pages/auth/login.html";
        };

        const logoutBtnSidebar = document.getElementById('logout-btn-sidebar');
        const logoutBtnNavbar = document.getElementById('logout-btn-navbar');

        if (logoutBtnSidebar) {
            logoutBtnSidebar.addEventListener('click', performLogout);
        }
        if (logoutBtnNavbar) {
            logoutBtnNavbar.addEventListener('click', performLogout);
        }
    }

    async function initializeLayout() {
        await Promise.all([
            loadComponent(componentPaths.sidebar, sidebarPlaceholder),
            loadComponent(componentPaths.navbar, navbarPlaceholder)
        ]);
        
        highlightActiveSidebarLink();
        handleSidebarToggle();
        handleLogout();
        
        const pageTitleEl = document.getElementById('page-title');
        if (pageTitleEl) {
            pageTitleEl.textContent = document.title.replace('Poultrix - ', '');
        }
        const userRoleEl = document.getElementById('user-role');
        if (userRoleEl) {
            userRoleEl.textContent = `Role: ${sessionStorage.getItem("userRole") || "Farm Owner"}`;
        }
    }

    initializeLayout();
});

