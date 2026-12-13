document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('secretarySearch');
    const statusFilter = document.getElementById('statusFilter');
    const tableBody = document.getElementById('secretaryTableBody');

    const editModal = document.getElementById('editSecretaryModal');
    const editForm = document.getElementById('editSecretaryForm');

    const editName = document.getElementById('editSecretaryName');
    const editUsername = document.getElementById('editSecretaryUsername');
    const editEmail = document.getElementById('editSecretaryEmail');
    const editContact = document.getElementById('editSecretaryContact');

    const accounts = Array.isArray(window.secretaryAccountsData)
        ? window.secretaryAccountsData
        : [];

    let currentPage = 1;
    const rowsPerPage = 8;
    let filteredRows = [];
    let previouslyFocused = null;

    function getRows() {
        return Array.from(tableBody?.querySelectorAll('tr') || []);
    }

    function filterAccounts() {
        const search = (searchInput?.value || '').toLowerCase().trim();
        const status = (statusFilter?.value || 'all').toLowerCase();

        filteredRows = getRows().filter(function (row) {
            const matchesSearch = row.textContent.toLowerCase().includes(search);

            const approval = (row.dataset.approval || '').toLowerCase();
            const account = (row.dataset.account || '').toLowerCase();

            let matchesStatus = true;

            if (status === 'approved') {
                matchesStatus = approval === 'approved';
            } else if (status === 'pending') {
                matchesStatus = approval === 'pending';
            } else if (status === 'active') {
                matchesStatus = account === 'active';
            } else if (status === 'inactive') {
                matchesStatus = account === 'inactive';
            }

            return matchesSearch && matchesStatus;
        });

        currentPage = 1;
        renderPage();
    }

    function renderPage() {
        const rows = getRows();
        const totalPages = Math.max(1, Math.ceil(filteredRows.length / rowsPerPage));

        if (currentPage > totalPages) currentPage = totalPages;

        rows.forEach(row => {
            row.hidden = true;
        });

        const start = (currentPage - 1) * rowsPerPage;
        const pageRows = filteredRows.slice(start, start + rowsPerPage);

        pageRows.forEach(row => {
            row.hidden = false;
        });

        const resultText = document.getElementById('tableResultText');
        const pageNumber = document.getElementById('pageNumber');
        const previousPage = document.getElementById('previousPage');
        const nextPage = document.getElementById('nextPage');

        if (resultText) {
            resultText.textContent = filteredRows.length
                ? `Showing ${start + 1}–${start + pageRows.length} of ${filteredRows.length} accounts`
                : 'No accounts found';
        }

        if (pageNumber) {
            pageNumber.textContent = `${currentPage} / ${totalPages}`;
        }

        if (previousPage) previousPage.disabled = currentPage <= 1;
        if (nextPage) nextPage.disabled = currentPage >= totalPages;

        const assignedCount = document.getElementById('assignedCount');
        if (assignedCount) assignedCount.textContent = filteredRows.length;
    }

    searchInput?.addEventListener('input', filterAccounts);
    statusFilter?.addEventListener('change', filterAccounts);

    document.getElementById('previousPage')?.addEventListener('click', function () {
        if (currentPage > 1) {
            currentPage--;
            renderPage();
        }
    });

    document.getElementById('nextPage')?.addEventListener('click', function () {
        const totalPages = Math.max(1, Math.ceil(filteredRows.length / rowsPerPage));

        if (currentPage < totalPages) {
            currentPage++;
            renderPage();
        }
    });

    function findAccount(id) {
        return accounts.find(account => String(account.id) === String(id));
    }

    function openEditModal(account) {
        if (!editModal || !editForm || !account) return;

        editForm.action = `/superadmin/secretary-accounts/${account.id}`;

        editName.value = account.name || '';
        editUsername.value = account.username || '';
        editEmail.value = account.email || '';
        editContact.value = account.contact || '';

        previouslyFocused = document.activeElement;

        editModal.classList.add('show');
        editModal.setAttribute('aria-hidden', 'false');
        editName.focus();
    }

    function closeEditModal() {
        if (!editModal) return;

        editModal.classList.remove('show');
        editModal.setAttribute('aria-hidden', 'true');

        previouslyFocused?.focus();
    }

    document.querySelectorAll('.edit-secretary').forEach(function (button) {
        button.addEventListener('click', function () {
            openEditModal(findAccount(button.dataset.id));
        });
    });

    document.getElementById('closeEditSecretaryModal')
        ?.addEventListener('click', closeEditModal);

    document.getElementById('cancelEditSecretary')
        ?.addEventListener('click', closeEditModal);

    editModal?.addEventListener('click', function (event) {
        if (event.target === editModal) closeEditModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && editModal?.classList.contains('show')) {
            closeEditModal();
        }
    });

    /*
     * Existing View Account modal
     */
    const accountModal = document.getElementById('accountModal');

    function openAccountModal(account) {
        if (!accountModal || !account) return;

        const fields = {
            modalName: account.name,
            modalUsername: account.username,
            modalBarangay: account.barangay,
            modalCode: account.barangay_code,
            modalPosition: account.position,
            modalEmail: account.email,
            modalContact: account.contact,
            modalSubmitted: account.submitted,
            modalApproval: account.approval_status,
            modalAccountStatus: account.account_status
        };

        Object.entries(fields).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) element.textContent = value || '—';
        });

        accountModal.classList.add('show');
        accountModal.setAttribute('aria-hidden', 'false');
    }

    document.querySelectorAll('.view-secretary').forEach(function (button) {
        button.addEventListener('click', function () {
            openAccountModal(findAccount(button.dataset.id));
        });
    });

    /*
     * Close existing modals using their close buttons.
     */
    document.querySelectorAll('.close-modal, [data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
            const modal = button.closest('.modal, .modal-overlay, .sa-modal-overlay');

            if (modal) {
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });

    document.querySelectorAll('.modal, .modal-overlay').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
            }
        });
    });

    /*
     * Application review is handled on Admin Verification & Approval.
     * This page only manages approved accounts.
     */
    const reviewButton = document.getElementById('reviewApplicationButton');

    if (reviewButton) {
        reviewButton.addEventListener('click', function () {
            window.location.href = '/superadmin/admin-verification-approval';
        });
    }

    document.querySelectorAll('.sa-server-message').forEach(function (message) {
        window.setTimeout(function () {
            message.style.display = 'none';
        }, 5000);
    });

    filterAccounts();
});