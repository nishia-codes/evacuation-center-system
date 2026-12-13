
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('adminRegisterForm');

    // Password visibility controls.
    document.querySelectorAll('.toggle-password').forEach(function (button) {

        button.addEventListener('click', function () {

            const target = document.getElementById(
                button.dataset.target
            );

            if (!target) return;

            const isPassword = target.type === 'password';

            target.type = isPassword ? 'text' : 'password';

            button.textContent = isPassword ? 'Hide' : 'Show';

            button.setAttribute(
                'aria-label',
                isPassword ? 'Hide password' : 'Show password'
            );

            button.setAttribute(
                'aria-pressed',
                isPassword ? 'true' : 'false'
            );

        });

    });

    // Display selected document filenames.
    document.querySelectorAll('.upload-row input[type="file"]').forEach(
        function (input) {

            input.addEventListener('change', function () {

                const targetId = input.dataset.fileName;

                const display = document.getElementById(targetId);

                if (!display) return;

                if (input.files && input.files.length > 0) {

                    display.textContent = input.files[0].name;

                } else {

                    display.textContent = 'No file selected';

                }

            });

        }
    );

    // Prevent duplicate submissions.
    if (form) {

        form.addEventListener('submit', function (event) {

            if (!form.checkValidity()) {

                event.preventDefault();

                form.reportValidity();

                return;

            }

            const password = document.getElementById('password');
            const confirmation = document.getElementById(
                'password_confirmation'
            );

            if (password && confirmation &&
                password.value !== confirmation.value) {

                event.preventDefault();

                confirmation.setCustomValidity(
                    'The passwords do not match.'
                );

                confirmation.reportValidity();

                confirmation.addEventListener('input', function () {
                    confirmation.setCustomValidity('');
                }, { once: true });

                return;

            }

            const submitButton = document.getElementById('submitButton');

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = 'Submitting application...';

            }

        });

    }

});
