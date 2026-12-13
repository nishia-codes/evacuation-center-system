document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('.disaster-content');
    if (!container) return;

    // Confirm before deleting an event
    const deleteForms = container.querySelectorAll('form.delete-form');
    deleteForms.forEach((form) => {
        form.addEventListener('submit', (e) => {
            const row = form.closest('tr');
            const eventName = row
                ? (row.querySelector('td strong')?.textContent || 'this event').trim()
                : 'this event';

            const confirmed = window.confirm(
                `Are you sure you want to delete "${eventName}"? This action cannot be undone.`
            );
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });

    // Focus first field after resetting a create/edit form
    const eventForms = container.querySelectorAll('form.event-form');
    eventForms.forEach((form) => {
        form.addEventListener('reset', () => {
            window.requestAnimationFrame(() => {
                const firstInput = form.querySelector('input:not([type="hidden"]), select, textarea');
                if (firstInput) {
                    firstInput.focus();
                }
            });
        });
    });
});