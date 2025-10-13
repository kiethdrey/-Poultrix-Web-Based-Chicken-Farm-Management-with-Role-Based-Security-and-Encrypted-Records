document.addEventListener('DOMContentLoaded', function() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const navbarPlaceholder = document.getElementById('navbar-container');
    const mainContent = document.getElementById('main-content');

    const componentPaths = {
        sidebar: '/assets/components main/sidebar.html',
        navbar: '/assets/components main/navbar.html',
    };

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

    function highlightActiveSidebarLink() {
        setTimeout(() => {
            if (!sidebarPlaceholder) return;
            const currentPath = window.location.pathname;
            const navLinks = sidebarPlaceholder.querySelectorAll('nav a');

            navLinks.forEach(link => {
                const linkPath = new URL(link.href, window.location.origin).pathname;
                
                link.classList.remove('bg-green-100', 'text-green-700', 'font-semibold');
                link.classList.add('text-gray-600', 'hover:bg-gray-100');

                if (currentPath.startsWith(linkPath) && linkPath !== '/') {
                    link.classList.add('bg-green-100', 'text-green-700', 'font-semibold');
                    link.classList.remove('text-gray-600', 'hover:bg-gray-100');
                }
            });
        }, 100);
    }

    function handleSidebarToggle() {
        setTimeout(() => {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.getElementById('toggle-menu-btn');

            if (!sidebar || !toggleBtn || !mainContent) {
                setTimeout(handleSidebarToggle, 200);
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
                    toggleBtn.className = 'flex items-center gap-2 p-2 rounded-md bg-green-600 text-white transition-colors';
                } else { // 'shown'
                    sidebar.classList.remove('-translate-x-full');
                    mainContent.style.marginLeft = '16rem';
                    toggleBtnText.textContent = 'Hide menu';
                    toggleBtn.className = 'flex items-center gap-2 p-2 rounded-md bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 transition-colors';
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

    async function initializeLayout() {
        await Promise.all([
            loadComponent(componentPaths.sidebar, sidebarPlaceholder),
            loadComponent(componentPaths.navbar, navbarPlaceholder)
        ]);
        
        highlightActiveSidebarLink();
        handleSidebarToggle();
        
        setTimeout(() => {
            const pageTitleEl = document.getElementById('page-title');
            if (pageTitleEl) {
                pageTitleEl.textContent = document.title.replace('Poultrix - ', '');
            }
        }, 100);
    }

    initializeLayout();
});

