document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('bmSearch');
    const statusFilter = document.getElementById('bmStatusFilter');
    const table = document.getElementById('bmTable');
    const emptyMessage = document.getElementById('bmEmpty');
    const countLabel = document.getElementById('bmCount');

    const viewModal = document.getElementById('bmViewModal');
    const viewClose = document.getElementById('bmViewClose');
    const viewCancel = document.getElementById('bmViewCancel');

    const editModal = document.getElementById('bmEditModal');
    const editForm = document.getElementById('bmEditForm');
    const editName = document.getElementById('bmEditName');
    const editAddress = document.getElementById('bmEditAddress');
    const editStatus = document.getElementById('bmEditStatus');

    let previouslyFocused = null;
    const totalRows = table ? table.querySelectorAll('tbody tr[data-status]').length : 0;

    // --- VIEW MODAL ---
    function openViewModal(button) {
        if (!viewModal) return;

        const rawStatus = (button.dataset.status || 'inactive').toLowerCase();
        const formattedStatus = rawStatus.charAt(0).toUpperCase() + rawStatus.slice(1);

        const fields = {
            bmDetailCode: button.dataset.code,
            bmDetailStatus: formattedStatus,
            bmDetailName: button.dataset.name,
            bmDetailSecretary: button.dataset.secretary,
            bmDetailRegistered: button.dataset.registered,
            bmDetailMunicipality: button.dataset.municipality,
            bmDetailProvince: button.dataset.province,
            bmDetailRegion: button.dataset.region,
            bmDetailAddress: button.dataset.address
        };

        Object.entries(fields).forEach(function ([id, value]) {
            const element = document.getElementById(id);
            if (element) element.textContent = value || '—';
        });

        const statusBadge = document.getElementById('bmDetailStatus');
        if (statusBadge) {
            statusBadge.classList.remove('bm-status-active', 'bm-status-inactive');
            statusBadge.classList.add(
                rawStatus === 'active' ? 'bm-status-active' : 'bm-status-inactive'
            );
        }

        previouslyFocused = document.activeElement;

        viewModal.classList.add('show');
        viewModal.setAttribute('aria-hidden', 'false');
        viewClose?.focus();
    }

    function closeViewModal() {
        if (!viewModal) return;

        viewModal.classList.remove('show');
        viewModal.setAttribute('aria-hidden', 'true');

        if (previouslyFocused) {
            previouslyFocused.focus();
            previouslyFocused = null;
        }
    }

    document.querySelectorAll('.bm-view').forEach(function (button) {
        button.addEventListener('click', function () {
            openViewModal(button);
        });
    });

    viewClose?.addEventListener('click', closeViewModal);
    viewCancel?.addEventListener('click', closeViewModal);

    viewModal?.addEventListener('click', function (event) {
        if (event.target === viewModal) {
            closeViewModal();
        }
    });

    // --- EDIT MODAL ---
    function openEditModal(button) {
        if (!editModal || !editForm) return;

        const id = button.dataset.id;

        editForm.action = `/superadmin/barangay-management/${id}`;
        editName.value = button.dataset.name || '';
        editAddress.value = button.dataset.address || '';
        editStatus.value = button.dataset.status || 'active';

        previouslyFocused = document.activeElement;

        editModal.classList.add('show');
        editModal.setAttribute('aria-hidden', 'false');
        editName.focus();
    }

    function closeEditModal() {
        if (!editModal) return;

        editModal.classList.remove('show');
        editModal.setAttribute('aria-hidden', 'true');

        if (previouslyFocused) {
            previouslyFocused.focus();
            previouslyFocused = null;
        }
    }

    document.querySelectorAll('.bm-edit').forEach(function (button) {
        button.addEventListener('click', function () {
            openEditModal(button);
        });
    });

    document.getElementById('bmEditClose')?.addEventListener('click', closeEditModal);
    document.getElementById('bmEditCancel')?.addEventListener('click', closeEditModal);

    editModal?.addEventListener('click', function (event) {
        if (event.target === editModal) {
            closeEditModal();
        }
    });

    // Close active modal on Escape
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (viewModal?.classList.contains('show')) {
                closeViewModal();
            } else if (editModal?.classList.contains('show')) {
                closeEditModal();
            }
        }
    });

    // --- SEARCH & FILTER ---
    function filterBarangays() {
        if (!table) return;

        const rows = table.querySelectorAll('tbody tr[data-status]');
        const search = (searchInput?.value || '').toLowerCase().trim();
        const selectedStatus = (statusFilter?.value || '').toLowerCase();

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.textContent.toLowerCase();
            const rowStatus = (row.dataset.status || '').toLowerCase();

            const matchesSearch = rowText.includes(search);
            const matchesStatus =
                selectedStatus === '' ||
                selectedStatus === 'all' ||
                rowStatus === selectedStatus;

            const visible = matchesSearch && matchesStatus;

            row.hidden = !visible;

            if (visible) visibleCount++;
        });

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount !== 0;
            emptyMessage.style.display = visibleCount === 0 ? 'flex' : 'none';
        }

        if (countLabel) {
            countLabel.textContent = `Showing ${visibleCount} of ${totalRows} records`;
        }
    }

    searchInput?.addEventListener('input', filterBarangays);
    statusFilter?.addEventListener('change', filterBarangays);

    // Auto-hide server feedback after 5 seconds
    document.querySelectorAll('.bm-server-message').forEach(function (message) {
        window.setTimeout(function () {
            message.style.display = 'none';
        }, 5000);
    });

    filterBarangays();
});