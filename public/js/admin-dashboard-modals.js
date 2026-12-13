document.addEventListener('DOMContentLoaded', () => {
    const openButtons = document.querySelectorAll('[data-open-modal]');
    const closeTriggers = document.querySelectorAll('[data-close-modal]');
    const eventSelectors = document.querySelectorAll('.js-event-selector');

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        const firstInput = modal.querySelector('input:not([type="hidden"]), textarea');
        if (firstInput) firstInput.focus();
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    // Dynamically update form action URL when switching Target Disaster Event
    eventSelectors.forEach((select) => {
        select.addEventListener('change', () => {
            const form = document.getElementById(select.dataset.formId);
            if (!form || !form.dataset.actionTemplate) return;
            form.action = form.dataset.actionTemplate.replace('__EVENT_ID__', select.value);
        });
    });

    openButtons.forEach((btn) => {
        btn.addEventListener('click', () => openModal(btn.dataset.openModal));
    });

    closeTriggers.forEach((el) => {
        el.addEventListener('click', () => closeModal(el.dataset.closeModal));
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.dash-modal:not([hidden])').forEach((m) => {
                m.hidden = true;
            });
            document.body.style.overflow = '';
        }
    });
});