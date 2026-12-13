document.addEventListener('DOMContentLoaded', function () {

    // ELEMENTS
    const tabs = document.querySelectorAll('.settings-tab');
    const panels = document.querySelectorAll('.settings-panel');

    const modal = document.getElementById('settingsModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalConfirm = document.getElementById('modalConfirm');
    const modalCancel = document.getElementById('modalCancel');

    const toast = document.getElementById('settingsToast');
    const toastMessage = document.getElementById('toastMessage');

    let confirmAction = null;
    let toastTimer = null;

    // TOAST NOTIFICATION
    function showToast(message) {
        toastMessage.textContent = message;
        toast.classList.add('show');

        clearTimeout(toastTimer);

        toastTimer = setTimeout(function () {
            toast.classList.remove('show');
        }, 3000);
    }

    // CONFIRMATION MODAL
    function showModal(title, message, callback, confirmText = 'Confirm') {
        modalTitle.textContent = title;
        modalMessage.textContent = message;
        modalConfirm.textContent = confirmText;

        confirmAction = callback;
        modal.classList.add('show');
    }

    function closeModal() {
        modal.classList.remove('show');
        confirmAction = null;
    }

    modalCancel.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    modalConfirm.addEventListener('click', function () {
        if (typeof confirmAction === 'function') {
            const action = confirmAction;
            closeModal();
            action();
        } else {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });


    // 1. TAB NAVIGATION
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {

            const target = this.dataset.tab;

            tabs.forEach(item => item.classList.remove('active'));
            panels.forEach(panel => panel.classList.remove('active'));

            this.classList.add('active');

            const selectedPanel = document.getElementById(target);

            if (selectedPanel) {
                selectedPanel.classList.add('active');
            }
        });
    });


    // 2. PROFILE PHOTO UPLOAD AND PREVIEW
    const uploadButton = document.getElementById('uploadPhoto');
    const photoInput = document.getElementById('profilePhoto');
    const profilePreview = document.getElementById('profilePreview');

    uploadButton.addEventListener('click', function () {
        photoInput.click();
    });

    photoInput.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            showToast('Please select a valid image.');
            this.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showToast('Image must not exceed 2 MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            profilePreview.style.backgroundImage =
                `url("${event.target.result}")`;

            profilePreview.classList.add('has-photo');

            try {
                localStorage.setItem(
                    'settingsProfilePhoto',
                    event.target.result
                );
            } catch (error) {
                showToast('Image is too large to store in browser storage.');
            }
        };

        reader.readAsDataURL(file);
    });

    // Restore saved photo preview
    const savedPhoto = localStorage.getItem('settingsProfilePhoto');

    if (savedPhoto) {
        profilePreview.style.backgroundImage = `url("${savedPhoto}")`;
        profilePreview.classList.add('has-photo');
    }


    // 3. PASSWORD VISIBILITY
    document.querySelectorAll('.toggle-password').forEach(function (button) {

        button.addEventListener('click', function () {

            const target = document.getElementById(this.dataset.target);

            if (!target) return;

            const isPassword = target.type === 'password';

            target.type = isPassword ? 'text' : 'password';

            this.innerHTML = isPassword
                ? '<i class="fa-regular fa-eye-slash"></i>'
                : '<i class="fa-regular fa-eye"></i>';
        });
    });


    // 4. SAVE FORM DATA IN BROWSER STORAGE
    function saveForm(form, storageKey) {

        const formData = {};

        new FormData(form).forEach(function (value, key) {
            formData[key] = value;
        });

        localStorage.setItem(storageKey, JSON.stringify(formData));
    }

    function restoreForm(form, storageKey) {

        const savedData = localStorage.getItem(storageKey);

        if (!savedData) return;

        try {
            const values = JSON.parse(savedData);

            Object.keys(values).forEach(function (key) {

                const field = form.elements.namedItem(key);

                if (field && values[key] !== undefined) {
                    field.value = values[key];
                }
            });

        } catch (error) {
            console.error('Unable to restore settings:', error);
        }
    }


    // Restore previously saved forms
    const accountForm = document.getElementById('accountForm');
    const systemForm = document.getElementById('systemForm');
    const barangayForm = document.getElementById('barangayForm');

    restoreForm(accountForm, 'adminAccountSettings');
    restoreForm(systemForm, 'systemConfiguration');
    restoreForm(barangayForm, 'barangayInformation');


    // 5. SAVE ACCOUNT SETTINGS
    accountForm.addEventListener('submit', function (event) {

        event.preventDefault();

        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const currentPassword = document.getElementById('currentPassword');

        if (newPassword || confirmPassword) {

            if (!currentPassword.value) {
                showToast('Enter your current password first.');
                currentPassword.focus();
                return;
            }

            if (newPassword.length < 8) {
                showToast('New password must have at least 8 characters.');
                return;
            }

            if (newPassword !== confirmPassword) {
                showToast('New password and confirmation do not match.');
                return;
            }
        }

        // Do not store passwords in browser storage.
        saveForm(accountForm, 'adminAccountSettings');

        currentPassword.value = '';
        document.getElementById('newPassword').value = '';
        document.getElementById('confirmPassword').value = '';

        showToast('Account settings saved successfully.');
    });


    // 6. SAVE SYSTEM SETTINGS
    systemForm.addEventListener('submit', function (event) {

        event.preventDefault();

        saveForm(systemForm, 'systemConfiguration');

        showToast('System settings saved successfully.');
    });


    // 7. SAVE BARANGAY INFORMATION
    barangayForm.addEventListener('submit', function (event) {

        event.preventDefault();

        saveForm(barangayForm, 'barangayInformation');

        showToast('Barangay information saved successfully.');
    });


    // 8. SYSTEM RESTORE DEFAULTS
    document.getElementById('restoreDefaults')
        .addEventListener('click', function () {

            showModal(
                'Restore Default Settings',
                'Are you sure you want to restore the system settings to their default values?',
                function () {

                    localStorage.removeItem('systemConfiguration');

                    systemForm.reset();

                    showToast('System defaults restored.');
                },
                'Restore Defaults'
            );
        });


    // 9. MANUAL BACKUP BUTTON
    document.getElementById('backupButton')
        .addEventListener('click', function () {

            showModal(
                'Manual Backup',
                'This is a frontend demonstration. No actual database backup will be created.',
                function () {
                    showToast('Backup simulation completed.');
                },
                'Continue'
            );
        });


    // 10. PUROK EDITING
    document.querySelectorAll('.purok-card').forEach(function (card) {

        const editButton = card.querySelector('.edit-purok');
        const saveButton = card.querySelector('.save-purok');

        const fields = card.querySelectorAll(
            '.purok-title, .purok-leader, .purok-population'
        );

        const purokId = card.dataset.purok;

        // Restore saved Purok data
        const savedPurok = localStorage.getItem('purok_' + purokId);

        if (savedPurok) {
            try {
                const data = JSON.parse(savedPurok);

                card.querySelector('.purok-title').value = data.title;
                card.querySelector('.purok-leader').value = data.leader;
                card.querySelector('.purok-population').value = data.population;

            } catch (error) {
                console.error('Unable to restore Purok data.');
            }
        }

        editButton.addEventListener('click', function () {

            fields.forEach(field => {
                field.readOnly = false;
            });

            card.classList.add('editing');

            editButton.disabled = true;
            saveButton.disabled = false;

            card.querySelector('.purok-title').focus();
        });

        saveButton.addEventListener('click', function () {

            const title = card.querySelector('.purok-title').value.trim();
            const leader = card.querySelector('.purok-leader').value.trim();
            const population = card.querySelector('.purok-population').value;

            if (!title || !leader || population === '' ||
                !Number.isInteger(Number(population)) ||
                Number(population) < 0) {

                showToast('Please enter valid Purok information.');
                return;
            }

            const data = {
                title: title,
                leader: leader,
                population: population
            };

            localStorage.setItem(
                'purok_' + purokId,
                JSON.stringify(data)
            );

            fields.forEach(field => {
                field.readOnly = true;
            });

            card.classList.remove('editing');

            editButton.disabled = false;
            saveButton.disabled = true;

            showToast('Purok ' + purokId + ' updated successfully.');
        });

    });


    // 11. INITIALIZE
    console.log('Settings module initialized successfully.');

});
