document.addEventListener('DOMContentLoaded', function () {

    const roleSelect = document.getElementById('role');
    const setupArea = document.querySelector('.setup-area');
    const password = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');

    // 1. SHOW SETUP AREA ONLY WHEN ADMIN IS SELECTED
    function updateSetupVisibility() {
        if (roleSelect && setupArea) {
            if (roleSelect.value === 'admin') {
                setupArea.style.display = 'block';
            } else {
                setupArea.style.display = 'none';
            }
        }
    }

    // Run on page load
    updateSetupVisibility();

    // Listen for dropdown changes
    if (roleSelect) {
        roleSelect.addEventListener('change', updateSetupVisibility);
    }

    // 2. SHOW / HIDE PASSWORD
    if (togglePassword && password) {
        togglePassword.addEventListener('click', function () {

            const showing = password.type === 'text';

            password.type = showing ? 'password' : 'text';

            togglePassword.classList.toggle('is-hidden', showing);

            togglePassword.setAttribute(
                'aria-label',
                showing ? 'Show password' : 'Hide password'
            );

        });
    }

});