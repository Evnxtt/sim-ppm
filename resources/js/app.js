import './bootstrap';
import 'bootstrap';

// Toggle sidebar in mobile view and desktop collapse functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.querySelector('.slide-sidebar-btn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();

            // Check if we're in mobile view (responsive behavior)
            const isMobile = window.innerWidth < 992;

            if (isMobile) {
                // Mobile behavior - toggle sidebar visibility
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            } else {
                // Desktop behavior - collapse sidebar
                sidebar.classList.toggle('collapsed');
            }
        });
    }

    // Close sidebar when clicking on overlay
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            this.classList.remove('active');
        });
    }

    // Toggle right sidebar
    const rightSidebarToggle = document.querySelector('.right-sidebar-toggle');
    const rightSidebar = document.getElementById('sidebar-right');

    if (rightSidebarToggle) {
        rightSidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            rightSidebar.classList.toggle('active');
        });
    }

    // Add active class to parent menu when submenu is active
    const maincatItems = document.querySelectorAll('.maincat');
    maincatItems.forEach(item => {
        const activeSubmenu = item.querySelector('.active');
        if (activeSubmenu) {
            item.classList.add('active');
        }
    });

    // Add theme functionality
    const themeButtons = document.querySelectorAll('.switch-theme');
    themeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const theme = this.id.replace('theme-', '');
            document.body.className = document.body.className.replace(/theme-\w+/g, '');
            document.body.classList.add('theme-' + theme);
        });
    });

    // Handle window resize for responsive sidebar behavior
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 992) {
            // On desktop, remove active class (mobile view) and keep sidebar open
            if (sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
            // Don't automatically uncollapse on resize to desktop
        } else {
            // On mobile, remove collapsed class if it exists
            if (sidebar.classList.contains('collapsed')) {
                sidebar.classList.remove('collapsed');
            }
        }
    });
});

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
