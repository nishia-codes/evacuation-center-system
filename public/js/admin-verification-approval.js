
document.addEventListener('DOMContentLoaded', function () {

    const table = document.getElementById('avTable');
    const searchInput = document.getElementById('avSearch');
    const tabs = document.querySelectorAll('.av-tab');
    const emptyMessage = document.getElementById('avEmpty');
    const resultCount = document.getElementById('avResultCount');

    let currentFilter = 'all';

    // Application filtering and searching.
    function filterApplications() {

        if (!table) return;

        const rows = table.querySelectorAll('tbody tr[data-status]');

        const searchValue = searchInput
            ? searchInput.value.toLowerCase().trim()
            : '';

        let visibleCount = 0;

        rows.forEach(function (row) {

            const status = row.dataset.status || '';

            const searchableText = row.dataset.search || '';

            const matchesStatus =
                currentFilter === 'all' ||
                status === currentFilter;

            const matchesSearch =
                searchableText.includes(searchValue);

            const visible = matchesStatus && matchesSearch;

            row.hidden = !visible;

            if (visible) visibleCount++;

        });

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount !== 0;
        }

        if (resultCount) {

            resultCount.textContent =
                'Showing ' + visibleCount + ' application(s)';

        }

    }

    tabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            currentFilter = tab.dataset.filter;

            tabs.forEach(function (item) {

                const active = item === tab;

                item.classList.toggle('active', active);

                item.setAttribute(
                    'aria-pressed',
                    active ? 'true' : 'false'
                );

            });

            filterApplications();

        });

    });

    if (searchInput) {

        searchInput.addEventListener(
            'input',
            filterApplications
        );

    }

    filterApplications();

    // Rejection modal.
    const modal = document.getElementById('rejectModal');

    const openButton = document.getElementById('openRejectModal');

    const rejectForm = document.getElementById('rejectForm');

    const reasonField = document.getElementById('rejection_reason');

    const modalDialog = modal
        ? modal.querySelector('.av-modal-dialog')
        : null;

    let previousFocus = null;

    function openModal() {

        if (!modal || !openButton || !rejectForm) return;

        const rejectUrl = openButton.dataset.rejectUrl;

        if (!rejectUrl) return;

        previousFocus = document.activeElement;

        rejectForm.action = rejectUrl;

        modal.classList.add('is-open');

        modal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';

        window.setTimeout(function () {

            if (reasonField) {
                reasonField.focus();
            } else if (modalDialog) {
                modalDialog.focus();
            }

        }, 50);

    }

    function closeModal() {

        if (!modal) return;

        modal.classList.remove('is-open');

        modal.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';

        if (previousFocus) {
            previousFocus.focus();
        }

    }

    if (openButton) {
        openButton.addEventListener('click', openModal);
    }

    if (modal) {

        modal.querySelectorAll('[data-close-modal]').forEach(
            function (button) {

                button.addEventListener('click', closeModal);

            }
        );

    }

    document.addEventListener('keydown', function (event) {

        if (!modal || !modal.classList.contains('is-open')) return;

        if (event.key === 'Escape') {

            event.preventDefault();

            closeModal();

            return;

        }

        // Keep keyboard focus inside the dialog.
        if (event.key === 'Tab' && modalDialog) {

            const focusable = modalDialog.querySelectorAll(
                'button:not([disabled]), textarea:not([disabled]), a[href], input:not([disabled])'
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

    // Character counter for rejection reason.
    const characterCount = document.querySelector(
        '.av-character-count'
    );

    if (reasonField && characterCount) {

        function updateCharacterCount() {

            characterCount.textContent =
                reasonField.value.length + ' / 1000 characters';

        }

        reasonField.addEventListener(
            'input',
            updateCharacterCount
        );

        updateCharacterCount();

    }

});
