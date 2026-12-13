/* =========================================================
   EVACUATION CENTER MANAGEMENT
   Search, filter, sorting, reset and delete confirmation
   ========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('centerSearch');
    const statusFilter = document.getElementById('statusFilter');
    const sortFilter = document.getElementById('sortFilter');
    const refreshButton = document.getElementById('refreshCenters');
    const tableBody = document.getElementById('centerTableBody');
    const emptyMessage = document.getElementById('emptyCenters');

    /*
    |--------------------------------------------------------------------------
    | TABLE SEARCH AND FILTER
    |--------------------------------------------------------------------------
    */

    function getRows() {
        if (!tableBody) return [];

        return Array.from(
            tableBody.querySelectorAll('tr:not(.server-empty-row)')
        );
    }

    function filterCenters() {

        const searchTerm = searchInput
            ? searchInput.value.trim().toLowerCase()
            : '';

        const selectedStatus = statusFilter
            ? statusFilter.value
            : 'All';

        let visibleCount = 0;

        getRows().forEach(function (row) {

            const name = row.dataset.name || '';
            const location = row.dataset.location || '';
            const status = row.dataset.status || '';

            const matchesSearch =
                name.includes(searchTerm) ||
                location.includes(searchTerm);

            const matchesStatus =
                selectedStatus === 'All' ||
                status === selectedStatus;

            const visible = matchesSearch && matchesStatus;

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount !== 0;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SORT CENTERS
    |--------------------------------------------------------------------------
    */

    function sortCenters() {

        if (!tableBody || !sortFilter) return;

        const sortValue = sortFilter.value;
        const rows = getRows();

        rows.sort(function (a, b) {

            if (sortValue === 'name') {

                return (a.dataset.name || '').localeCompare(
                    b.dataset.name || ''
                );

            }

            if (sortValue === 'capacity') {

                return Number(b.dataset.capacity || 0) -
                    Number(a.dataset.capacity || 0);

            }

            if (sortValue === 'occupancy') {

                return Number(b.dataset.occupancy || 0) -
                    Number(a.dataset.occupancy || 0);

            }

            return 0;
        });

        rows.forEach(function (row) {
            tableBody.appendChild(row);
        });

        filterCenters();
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH EVENTS
    |--------------------------------------------------------------------------
    */

    if (searchInput) {
        searchInput.addEventListener('input', filterCenters);
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', filterCenters);
    }

    if (sortFilter) {
        sortFilter.addEventListener('change', sortCenters);
    }

    /*
    |--------------------------------------------------------------------------
    | RESET FILTERS
    |--------------------------------------------------------------------------
    */

    if (refreshButton) {

        refreshButton.addEventListener('click', function () {

            if (searchInput) {
                searchInput.value = '';
            }

            if (statusFilter) {
                statusFilter.value = 'All';
            }

            if (sortFilter) {
                sortFilter.value = 'name';
            }

            sortCenters();

        });

    }

    /*
    |--------------------------------------------------------------------------
    | DELETE CONFIRMATION
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.delete-center-form').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            const button = form.querySelector('button[type="submit"]');

            const centerName = button
                ? button.dataset.centerName
                : 'this evacuation center';

            const confirmed = window.confirm(
                'Are you sure you want to delete "' +
                centerName +
                '"? This action cannot be undone.'
            );

            if (!confirmed) {
                event.preventDefault();
            }

        });

    });

    /*
    |--------------------------------------------------------------------------
    | FORM SUBMISSION FEEDBACK
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll(
        '#registerCenterForm, form[action*="evacuation-centers"]'
    ).forEach(function (form) {

        form.addEventListener('submit', function () {

            const submitButton = form.querySelector(
                'button[type="submit"]'
            );

            if (submitButton && form.checkValidity()) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-disabled', 'true');
                submitButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Processing...';
            }

        });

    });

    /*
    |--------------------------------------------------------------------------
    | INITIALIZE
    |--------------------------------------------------------------------------
    */

    filterCenters();

});