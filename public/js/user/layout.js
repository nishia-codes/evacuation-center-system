
document.addEventListener('DOMContentLoaded', function () {
    const appContainer = document.querySelector('.app-container');
    const menuToggle = document.getElementById('sidebarToggle');

    if (!appContainer || !menuToggle) {
        return;
    }

    menuToggle.addEventListener('click', function () {
        if (window.innerWidth <= 768) {
            const isOpen = appContainer.classList.toggle('mobile-sidebar-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        } else {
            const isCollapsed = appContainer.classList.toggle('sidebar-collapsed');
            menuToggle.setAttribute('aria-expanded', String(!isCollapsed));
        }
    });

    document.addEventListener('click', function (event) {
        if (
            window.innerWidth <= 768 &&
            appContainer.classList.contains('mobile-sidebar-open') &&
            !event.target.closest('.sidebar') &&
            !event.target.closest('#sidebarToggle')
        ) {
            appContainer.classList.remove('mobile-sidebar-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) {
            appContainer.classList.remove('mobile-sidebar-open');
            menuToggle.setAttribute('aria-expanded', 'true');
        } else {
            appContainer.classList.remove('sidebar-collapsed');
        }
    });
});
