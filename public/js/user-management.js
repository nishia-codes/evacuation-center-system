document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | PASSWORD VISIBILITY
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('[data-toggle]').forEach(function (button) {

        button.addEventListener('click', function () {

            const inputId = button.dataset.toggle;
            const input = document.getElementById(inputId);

            if (!input) return;

            const showing = input.type === 'password';

            input.type = showing ? 'text' : 'password';

            button.setAttribute('aria-pressed', String(showing));

            button.setAttribute(
                'aria-label',
                showing ? 'Hide password' : 'Show password'
            );

            const icon = button.querySelector('i');

            if (icon) {
                icon.classList.toggle('fa-eye', !showing);
                icon.classList.toggle('fa-eye-slash', showing);
            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD MODAL
    |--------------------------------------------------------------------------
    */

    const resetModal = document.getElementById('resetModal');
    const resetForm = document.getElementById('resetForm');

    let previousFocus = null;

    function openResetModal(button) {

        if (!resetModal || !resetForm) return;

        previousFocus = button;

        const name = button.dataset.name;
        const username = button.dataset.username;
        const url = button.dataset.url;

        document.getElementById('resetName').textContent = name;
        document.getElementById('resetUsername').textContent = username;

        resetForm.action = url;

        resetForm.reset();

        resetModal.classList.add('show');
        resetModal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';

        document.getElementById('resetPassword').focus();
    }

    function closeResetModal() {

        if (!resetModal) return;

        resetModal.classList.remove('show');
        resetModal.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

        if (previousFocus) {
            previousFocus.focus();
        }

    }

    document.querySelectorAll('[data-open-reset]').forEach(function (button) {

        button.addEventListener('click', function () {
            openResetModal(button);
        });

    });

    document.querySelectorAll('[data-close-reset]').forEach(function (button) {

        button.addEventListener('click', closeResetModal);

    });

    if (resetModal) {

        resetModal.addEventListener('click', function (event) {

            if (event.target === resetModal) {
                closeResetModal();
            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | MODAL KEYBOARD SUPPORT
    |--------------------------------------------------------------------------
    */

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {

            if (resetModal && resetModal.classList.contains('show')) {
                closeResetModal();
            }

        }

        if (
            event.key === 'Tab' &&
            resetModal &&
            resetModal.classList.contains('show')
        ) {

            const focusable = resetModal.querySelectorAll(
                'button:not([disabled]), input:not([disabled]), a[href]'
            );

            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {

                event.preventDefault();
                last.focus();

            } else if (
                !event.shiftKey &&
                document.activeElement === last
            ) {

                event.preventDefault();
                first.focus();

            }

        }

    });


    /*
    |--------------------------------------------------------------------------
    | RESET PASSWORD CONFIRMATION
    |--------------------------------------------------------------------------
    */

    if (resetForm) {

        resetForm.addEventListener('submit', function (event) {

            const password = document.getElementById('resetPassword').value;

            const confirmation = document.getElementById(
                'resetPasswordConfirmation'
            ).value;

            if (password.length < 8) {

                event.preventDefault();

                alert('Password must contain at least 8 characters.');

                return;

            }

            if (password !== confirmation) {

                event.preventDefault();

                alert('Passwords do not match.');

                document.getElementById(
                    'resetPasswordConfirmation'
                ).focus();

            }

        });

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIRM DISABLE / ENABLE / DELETE
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const message = form.dataset.confirm;

            if (!window.confirm(message)) {
                event.preventDefault();
            }

        });

    });


    /*
    |--------------------------------------------------------------------------
    | CREATE BHW FORM VALIDATION
    |--------------------------------------------------------------------------
    */

    const createForm = document.getElementById('createForm');

    if (createForm) {

        createForm.addEventListener('submit', function (event) {

            const password = document.getElementById('pw1');
            const confirmation = document.getElementById('pw2');

            if (password && confirmation) {

                if (password.value !== confirmation.value) {

                    event.preventDefault();

                    alert('Passwords do not match.');

                    confirmation.focus();

                    return;

                }

            }

        });

    }

});