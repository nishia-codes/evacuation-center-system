
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // 1. BARANGAY CODE AUTO FORMAT
    // ==========================================

    const barangayCode = document.getElementById('code');

    if (barangayCode) {
        barangayCode.addEventListener('input', function () {
            this.value = this.value.toUpperCase();
        });
    }


    // ==========================================
    // 2. BARANGAY REGISTRATION FORM
    // ==========================================

    const registrationForm = document.getElementById(
        'barangayRegistrationForm'
    );

    if (registrationForm) {

        registrationForm.addEventListener('submit', function (event) {

            // Read the correct input IDs from the Blade form.
            const code = document.getElementById('code')?.value.trim();
            const name = document.getElementById('name')?.value.trim();

            // Check required fields.
            if (!code || !name) {
                event.preventDefault();

                alert('Please enter the Barangay Code and Barangay Name.');

                return;
            }

            // Ask for confirmation.
            const confirmed = confirm(
                'Are you sure you want to register ' +
                name + ' (' + code + ')?'
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            // IMPORTANT:
            // Do not prevent the normal form submission here.
            // Laravel will receive the POST request through:
            // superadmin.register-barangay.store

        });

    }

});
