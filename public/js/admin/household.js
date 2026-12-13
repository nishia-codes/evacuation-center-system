document.addEventListener('DOMContentLoaded', () => {
    const rejectForm = document.getElementById('rejectHouseholdForm');
    if (rejectForm) {
        rejectForm.addEventListener('submit', (e) => {
            const remarksField = document.getElementById('return_remarks');
            if (remarksField && remarksField.value.trim().length < 5) {
                e.preventDefault();
                remarksField.focus();
                alert('Please enter at least 5 characters explaining why the household is returned.');
            }
        });
    }
});