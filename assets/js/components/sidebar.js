export function initializeSidebar() {
    const sidebarPlaceholder = document.getElementById('sidebar-placeholder');
    const sidebarFullPath = '/pages/templates/components/sidebar.html';
    const sidebarHiddenPath = '/pages/templates/components/sidebar-hidden.html';

    // Function to load a component
    function loadComponent(url, placeholder) {
        return fetch(url)
            .then(response => {
                if (!response.ok) throw new Error(`Sidebar not found: ${url}`);
                return response.text();
            })
            .then(html => placeholder.innerHTML = html);
    }

    // Function to highlight the active link
    function highlightActiveLink(sidebarState) {
        const currentPath = window.location.pathname;
        const navLinks = document.querySelectorAll(sidebarState === 'hidden' ? 'nav a[title]' : 'nav a[id^="nav-"]');

        navLinks.forEach(link => {
            const linkPath = new URL(link.href).pathname;
            const activeClasses = sidebarState === 'hidden'
                ? ['bg-green-100', 'text-green-700']
                : ['bg-green-100', 'text-green-700', 'font-semibold'];
            
            if (currentPath.endsWith(linkPath)) {
                link.classList.add(...activeClasses);
                link.classList.remove('text-gray-600');
            }
        });
    }
    
    // Function to update the sidebar based on its state
    async function updateSidebar() {
        const sidebarState = sessionStorage.getItem('sidebarState') || 'shown';
        const sidebarUrl = sidebarState === 'hidden' ? sidebarHiddenPath : sidebarFullPath;
        
        await loadComponent(sidebarUrl, sidebarPlaceholder);
        highlightActiveLink(sidebarState);
    }

    // Initial load
    updateSidebar();
    
    // Return the update function so appConfig.js can call it
    return { updateSidebar };
}