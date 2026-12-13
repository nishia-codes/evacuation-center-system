
document.addEventListener('DOMContentLoaded', function () {

    const STORAGE_KEY = 'bhw_evacuee_movements';

    /* =====================================================
       SHARED HELPERS
    ===================================================== */

    function getSavedMovements() {
        try {
            const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));
            return Array.isArray(saved) ? saved : [];
        } catch (error) {
            return [];
        }
    }

    function saveMovements(records) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(records));
    }

    function formatMovementDate(date, time) {
        if (!date || !time) {
            return '—';
        }

        const parsedDate = new Date(date + 'T' + time);

        if (Number.isNaN(parsedDate.getTime())) {
            return date + ' ' + time;
        }

        return parsedDate.toLocaleString('en-US', {
            month: 'short',
            day: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function getStatusClass(status) {
        if (status === 'Checked In') {
            return 'status-checked-in';
        }

        if (status === 'Transferred') {
            return 'status-transferred';
        }

        return 'status-released';
    }

    function createCell(text, className = '') {
        const cell = document.createElement('td');

        if (className) {
            cell.className = className;
        }

        cell.textContent = text || '—';

        return cell;
    }

    /* =====================================================
       MONITORING PAGE: SEARCH AND FILTER
    ===================================================== */

    const monitorSearch = document.getElementById('monitorSearch');
    const centerFilter = document.getElementById('centerFilter');
    const statusFilter = document.getElementById('statusFilter');
    const monitorTableBody = document.getElementById('monitorTableBody');
    const emptyMessage = document.getElementById('emptyMessage');
    const recordCount = document.getElementById('recordCount');

    function filterMonitoringRecords() {

        if (!monitorTableBody) {
            return;
        }

        const searchValue = monitorSearch
            ? monitorSearch.value.toLowerCase().trim()
            : '';

        const selectedCenter = centerFilter
            ? centerFilter.value.toLowerCase()
            : '';

        const selectedStatus = statusFilter
            ? statusFilter.value.toLowerCase()
            : '';

        const rows = monitorTableBody.querySelectorAll('tr');

        let visibleCount = 0;

        rows.forEach(function (row) {

            const rowText = row.textContent.toLowerCase();

            const centerCell = row.cells[3];
            const statusCell = row.cells[4];

            const rowCenter = centerCell
                ? centerCell.textContent.trim().toLowerCase()
                : '';

            const rowStatus = statusCell
                ? statusCell.textContent.trim().toLowerCase()
                : '';

            const matchesSearch = rowText.includes(searchValue);

            const matchesCenter =
                !selectedCenter || rowCenter === selectedCenter;

            const matchesStatus =
                !selectedStatus || rowStatus === selectedStatus;

            const showRow =
                matchesSearch && matchesCenter && matchesStatus;

            row.style.display = showRow ? '' : 'none';

            if (showRow) {
                visibleCount++;
            }

        });

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount !== 0;
        }

        if (recordCount) {
            recordCount.textContent =
                'Showing ' + visibleCount + ' movement records';
        }
    }

    if (monitorSearch) {
        monitorSearch.addEventListener('input', filterMonitoringRecords);
    }

    if (centerFilter) {
        centerFilter.addEventListener('change', filterMonitoringRecords);
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', filterMonitoringRecords);
    }

    /* =====================================================
       MONITORING PAGE: MOVEMENT DETAILS MODAL
    ===================================================== */

    const movementModal = document.getElementById('movementDetailsModal');

    function openMovementModal(data) {

        if (!movementModal) {
            return;
        }

        document.getElementById('detailHousehold').textContent =
            data.household || '—';

        document.getElementById('detailIndividual').textContent =
            data.individual || '—';

        document.getElementById('detailPurok').textContent =
            data.purok || '—';

        document.getElementById('detailCenter').textContent =
            data.center || '—';

        document.getElementById('detailStatus').textContent =
            data.status || '—';

        document.getElementById('detailDate').textContent =
            data.date || '—';

        document.getElementById('detailRemarks').textContent =
            data.remarks || 'No additional remarks.';

        movementModal.classList.add('show');
        movementModal.setAttribute('aria-hidden', 'false');

        document.body.style.overflow = 'hidden';
    }

    function closeMovementModal() {

        if (!movementModal) {
            return;
        }

        movementModal.classList.remove('show');
        movementModal.setAttribute('aria-hidden', 'true');

        document.body.style.overflow = '';
    }

    if (monitorTableBody) {

        monitorTableBody.addEventListener('click', function (event) {

            const button = event.target.closest('.view-movement');

            if (!button) {
                return;
            }

            openMovementModal({
                household: button.dataset.household,
                individual: button.dataset.individual,
                purok: button.dataset.purok,
                center: button.dataset.center,
                status: button.dataset.status,
                date: button.dataset.date,
                remarks: button.dataset.remarks
            });

        });

    }

    if (movementModal) {

        movementModal.querySelectorAll('[data-close-monitor-modal]')
            .forEach(function (element) {

                element.addEventListener('click', closeMovementModal);

            });

        document.addEventListener('keydown', function (event) {

            if (
                event.key === 'Escape' &&
                movementModal.classList.contains('show')
            ) {
                closeMovementModal();
            }

        });

    }

    /* =====================================================
       MONITORING PAGE: ADD SAVED MOVEMENT RECORDS
    ===================================================== */

    function addSavedMovementRows() {

        if (!monitorTableBody) {
            return;
        }

        const savedRecords = getSavedMovements();

        savedRecords.forEach(function (record) {

            const row = document.createElement('tr');

            row.appendChild(
                createCell(record.household, 'person-name')
            );

            row.appendChild(
                createCell(record.individual)
            );

            row.appendChild(
                createCell(record.purok)
            );

            row.appendChild(
                createCell(record.center)
            );

            const statusCell = document.createElement('td');
            const statusBadge = document.createElement('span');

            statusBadge.className =
                'evacuee-status ' + getStatusClass(record.status);

            statusBadge.textContent = record.status;

            statusCell.appendChild(statusBadge);
            row.appendChild(statusCell);

            const movementDate = formatMovementDate(
                record.date,
                record.time
            );

            row.appendChild(
                createCell(movementDate)
            );

            const actionCell = document.createElement('td');
            const viewButton = document.createElement('button');

            viewButton.type = 'button';
            viewButton.className =
                'evacuee-table-action view-movement';

            viewButton.innerHTML =
                '<i class="fa-regular fa-eye"></i> View';

            viewButton.dataset.household = record.household;
            viewButton.dataset.individual = record.individual;
            viewButton.dataset.purok = record.purok;
            viewButton.dataset.center = record.center;
            viewButton.dataset.status = record.status;
            viewButton.dataset.date = movementDate;
            viewButton.dataset.remarks = record.remarks || '';

            actionCell.appendChild(viewButton);
            row.appendChild(actionCell);

            monitorTableBody.appendChild(row);

        });

        filterMonitoringRecords();
        updateSummaryCards(savedRecords);
    }

    /* =====================================================
       MONITORING PAGE: SUMMARY CARDS
    ===================================================== */

    function updateSummaryCards(records) {

        const today = new Date().toISOString().split('T')[0];

        let arrivals = 0;
        let transfers = 0;
        let releases = 0;

        records.forEach(function (record) {

            if (record.status === 'Checked In') {

                if (record.date === today) {
                    arrivals++;
                }

            } else if (record.status === 'Transferred') {

                transfers++;

            } else if (record.status === 'Released / Returned') {

                releases++;

            }

        });

        const arrivalElement =
            document.getElementById('newArrivals');

        const transferElement =
            document.getElementById('transferredCount');

        const releaseElement =
            document.getElementById('releasedCount');

        const evacuatedElement =
            document.getElementById('currentlyEvacuated');

        if (arrivalElement) {
            arrivalElement.textContent = 12 + arrivals;
        }

        if (transferElement) {
            transferElement.textContent = 5 + transfers;
        }

        if (releaseElement) {
            releaseElement.textContent = 8 + releases;
        }

        if (evacuatedElement) {
            evacuatedElement.textContent =
                Math.max(0, 86 + records.filter(function (record) {
                    return record.status === 'Checked In';
                }).length - releases);
        }
    }

    if (monitorTableBody) {
        addSavedMovementRows();
    }

    /* =====================================================
       RECORD MOVEMENT PAGE: FORM ELEMENTS
    ===================================================== */

    const movementForm = document.getElementById('movementRecordForm');

    if (movementForm) {

        const movementType =
            document.getElementById('movementType');

        const destinationField =
            document.getElementById('destinationField');

        const destination =
            document.getElementById('destination');

        const center =
            document.getElementById('center');

        const status =
            document.getElementById('status');

        const movementDate =
            document.getElementById('movementDate');

        const movementTime =
            document.getElementById('movementTime');

        /* SET DEFAULT DATE AND TIME */

        function setDefaultDateTime() {

            const now = new Date();

            const localDate = new Date(
                now.getTime() - now.getTimezoneOffset() * 60000
            );

            const dateValue = localDate
                .toISOString()
                .slice(0, 10);

            const timeValue = localDate
                .toISOString()
                .slice(11, 16);

            if (movementDate && !movementDate.value) {
                movementDate.value = dateValue;
            }

            if (movementTime && !movementTime.value) {
                movementTime.value = timeValue;
            }
        }

        setDefaultDateTime();

        /* MOVEMENT TYPE AND STATUS */

        function updateMovementFields() {

            if (!movementType) {
                return;
            }

            const type = movementType.value;

            if (destinationField && destination) {

                const isTransfer = type === 'Transfer';

                destinationField.hidden = !isTransfer;
                destination.required = isTransfer;

                if (!isTransfer) {
                    destination.value = '';
                }
            }

            if (status) {

                if (type === 'Arrival / Check-in') {
                    status.value = 'Checked In';
                } else if (type === 'Transfer') {
                    status.value = 'Transferred';
                } else if (type === 'Release / Return') {
                    status.value = 'Released / Returned';
                } else {
                    status.value = '';
                }
            }
        }

        if (movementType) {
            movementType.addEventListener(
                'change',
                updateMovementFields
            );
        }

        /* PREVENT TRANSFER TO SAME CENTER */

        if (destination && center) {

            center.addEventListener('change', function () {

                Array.from(destination.options).forEach(function (option) {

                    if (!option.value) {
                        return;
                    }

                    option.disabled =
                        option.value === center.value;

                });

                if (destination.value === center.value) {
                    destination.value = '';
                }

            });

        }

        /* SAVE MOVEMENT RECORD */

        movementForm.addEventListener('submit', function (event) {

            event.preventDefault();

            if (!movementForm.reportValidity()) {
                return;
            }

            const household =
                document.getElementById('household').value.trim();

            const individual =
                document.getElementById('individual').value.trim();

            const purok =
                document.getElementById('purok').value;

            const type =
                movementType.value;

            const currentCenter =
                center.value;

            const transferDestination =
                destination ? destination.value : '';

            const date =
                movementDate.value;

            const time =
                movementTime.value;

            const remarks =
                document.getElementById('remarks').value.trim();

            const selectedStatus =
                status.value;

            if (
                type === 'Transfer' &&
                (!transferDestination || transferDestination === currentCenter)
            ) {
                alert('Please select a different destination evacuation center.');
                return;
            }

            const finalCenter =
                type === 'Transfer'
                    ? transferDestination
                    : currentCenter;

            const record = {
                id: Date.now(),
                household: household,
                individual: individual,
                purok: purok,
                movementType: type,
                previousCenter: currentCenter,
                center: finalCenter,
                destination: transferDestination,
                status: selectedStatus,
                date: date,
                time: time,
                remarks: remarks
            };

            const savedRecords = getSavedMovements();

            savedRecords.push(record);

            try {

                saveMovements(savedRecords);

            } catch (error) {

                alert('Unable to save the demonstration record in this browser.');
                return;

            }

            const returnUrl =
                movementForm.dataset.returnUrl;

            alert('Movement record saved successfully.');

            if (returnUrl) {
                window.location.href = returnUrl;
            }

        });

    }

});
