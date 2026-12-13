document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // HOUSEHOLD MASTERLIST SAMPLE DATA
    // ==========================================

    const householdMembers = [
        {
            id: 'HH-001',
            head: 'Maria Santos',
            name: 'Maria Santos',
            birthdate: 'May 18, 1984',
            age: 42,
            sex: 'Female',
            relationship: 'Household Head',
            purok: 'Purok 1',
            contact: '0917-123-4567',
            vulnerability: 'None',
            health: 'None',
            status: 'Active'
        },
        {
            id: 'HH-001',
            head: 'Maria Santos',
            name: 'Juan Santos',
            birthdate: 'Feb 10, 1980',
            age: 46,
            sex: 'Male',
            relationship: 'Spouse',
            purok: 'Purok 1',
            contact: '0917-123-4567',
            vulnerability: 'None',
            health: 'None',
            status: 'Active'
        },
        {
            id: 'HH-001',
            head: 'Maria Santos',
            name: 'Carlo Santos',
            birthdate: 'Aug 22, 2012',
            age: 13,
            sex: 'Male',
            relationship: 'Son',
            purok: 'Purok 1',
            contact: '0917-123-4567',
            vulnerability: 'Minor',
            health: 'None',
            status: 'Active'
        },
        {
            id: 'HH-002',
            head: 'Pedro Reyes',
            name: 'Pedro Reyes',
            birthdate: 'Mar 12, 1975',
            age: 51,
            sex: 'Male',
            relationship: 'Household Head',
            purok: 'Purok 2',
            contact: '0918-234-5678',
            vulnerability: 'None',
            health: 'None',
            status: 'Active'
        },
        {
            id: 'HH-002',
            head: 'Pedro Reyes',
            name: 'Ana Reyes',
            birthdate: 'Jul 20, 1978',
            age: 48,
            sex: 'Female',
            relationship: 'Spouse',
            purok: 'Purok 2',
            contact: '0918-234-5678',
            vulnerability: 'None',
            health: 'None',
            status: 'Active'
        },
        {
            id: 'HH-002',
            head: 'Pedro Reyes',
            name: 'Luisa Reyes',
            birthdate: 'Jan 8, 1954',
            age: 72,
            sex: 'Female',
            relationship: 'Mother',
            purok: 'Purok 2',
            contact: '0918-234-5678',
            vulnerability: 'Senior Citizen',
            health: 'Hypertension',
            status: 'Active'
        },
        {
            id: 'HH-003',
            head: 'Rosa Mendoza',
            name: 'Rosa Mendoza',
            birthdate: 'Apr 15, 1988',
            age: 38,
            sex: 'Female',
            relationship: 'Household Head',
            purok: 'Purok 3',
            contact: '0919-345-6789',
            vulnerability: 'None',
            health: 'None',
            status: 'Active'
        },
        {
            id: 'HH-003',
            head: 'Rosa Mendoza',
            name: 'Mark Mendoza',
            birthdate: 'Jun 12, 2015',
            age: 11,
            sex: 'Male',
            relationship: 'Son',
            purok: 'Purok 3',
            contact: '0919-345-6789',
            vulnerability: 'Minor',
            health: 'None',
            status: 'Active'
        }
    ];

    // ==========================================
    // MASTERLIST ELEMENTS
    // ==========================================

    const tableBody = document.getElementById('householdTableBody');

    if (tableBody) {

        const search = document.getElementById('householdSearch');
        const purok = document.getElementById('purokFilter');
        const vulnerability = document.getElementById('vulnerabilityFilter');
        const status = document.getElementById('householdStatusFilter');

        const previousButton = document.getElementById('previousPage');
        const nextButton = document.getElementById('nextPage');
        const nextArrow = document.getElementById('nextPageArrow');

        let currentPage = 1;
        const rowsPerPage = 3;

        function renderMasterlist() {

            const keyword = search.value.toLowerCase().trim();

            const filtered = householdMembers.filter(member => {

                const matchesSearch =
                    member.id.toLowerCase().includes(keyword) ||
                    member.name.toLowerCase().includes(keyword) ||
                    member.head.toLowerCase().includes(keyword);

                const matchesPurok =
                    purok.value === 'All' || member.purok === purok.value;

                const matchesVulnerability =
                    vulnerability.value === 'All' ||
                    member.vulnerability === vulnerability.value;

                const matchesStatus =
                    status.value === 'All' || member.status === status.value;

                return matchesSearch &&
                    matchesPurok &&
                    matchesVulnerability &&
                    matchesStatus;
            });

            const totalPages = Math.max(1, Math.ceil(filtered.length / rowsPerPage));

            if (currentPage > totalPages) {
                currentPage = totalPages;
            }

            const start = (currentPage - 1) * rowsPerPage;
            const displayed = filtered.slice(start, start + rowsPerPage);

            tableBody.innerHTML = displayed.map(member => `
                <tr>
                    <td>${member.id}</td>
                    <td>${member.head}</td>
                    <td>${member.name}</td>
                    <td>${member.birthdate}</td>
                    <td>${member.age}</td>
                    <td>${member.sex}</td>
                    <td>${member.relationship}</td>
                    <td>${member.purok}</td>
                    <td>${member.contact}</td>
                    <td>${member.vulnerability}</td>
                    <td>${member.health}</td>
                    <td>
                        <span class="hm-status ${member.status.toLowerCase()}">
                            ${member.status}
                        </span>
                    </td>
                </tr>
            `).join('');

            document.getElementById('emptyHouseholds').hidden =
                filtered.length > 0;

            const first = filtered.length ? start + 1 : 0;
            const last = Math.min(start + rowsPerPage, filtered.length);

            document.getElementById('recordCount').textContent =
                `Showing ${first}-${last} of ${filtered.length} sample members`;

            document.getElementById('pageLabel').textContent =
                `Page ${currentPage} of ${totalPages}`;

            document.getElementById('currentPage').textContent = currentPage;
            nextButton.textContent = Math.min(currentPage + 1, totalPages);

            previousButton.disabled = currentPage === 1;
            nextButton.disabled = currentPage >= totalPages;
            nextArrow.disabled = currentPage >= totalPages;
        }

        search.addEventListener('input', function () {
            currentPage = 1;
            renderMasterlist();
        });

        [purok, vulnerability, status].forEach(filter => {
            filter.addEventListener('change', function () {
                currentPage = 1;
                renderMasterlist();
            });
        });

        previousButton.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage--;
                renderMasterlist();
            }
        });

        nextButton.addEventListener('click', function () {
            currentPage++;
            renderMasterlist();
        });

        nextArrow.addEventListener('click', function () {
            currentPage++;
            renderMasterlist();
        });

        renderMasterlist();
    }


    // ==========================================
    // REVIEW REGISTRATION PAGE
    // ==========================================

    const approveButton = document.getElementById('approveRegistration');
    const returnButton = document.getElementById('returnRegistration');

    if (approveButton && returnButton) {

        const checklist = document.querySelectorAll('.review-check');

        const approveModal = document.getElementById('approveModal');
        const returnModal = document.getElementById('returnModal');
        const resultModal = document.getElementById('resultModal');

        const remarks = document.getElementById('adminRemarks');
        const warning = document.getElementById('checklistWarning');

        let resultAction = '';

        function openModal(modal) {
            modal.classList.add('show');
        }

        function closeModal(modal) {
            modal.classList.remove('show');
        }

        // CHECKLIST VALIDATION
        function allChecklistCompleted() {
            return Array.from(checklist).every(item => item.checked);
        }

        checklist.forEach(item => {
            item.addEventListener('change', function () {
                warning.hidden = true;
            });
        });

        // APPROVE BUTTON
        approveButton.addEventListener('click', function () {

            if (!allChecklistCompleted()) {
                warning.hidden = false;
                return;
            }

            warning.hidden = true;
            openModal(approveModal);
        });

        // RETURN BUTTON
        returnButton.addEventListener('click', function () {

            if (!remarks.value.trim()) {
                remarks.focus();
                remarks.style.borderColor = '#e34e5e';

                alert('Please enter Admin Remarks explaining what needs to be corrected before returning the registration.');
                return;
            }

            remarks.style.borderColor = '';
            openModal(returnModal);
        });

        // CONFIRM APPROVAL
        document.getElementById('confirmApprove').addEventListener('click', function () {

            closeModal(approveModal);

            resultAction = 'approve';

            document.getElementById('resultIcon').className =
                'hm-modal-icon success-icon';

            document.getElementById('resultIcon').innerHTML =
                '<i class="fa-solid fa-check"></i>';

            document.getElementById('resultTitle').textContent =
                'Registration Approved';

            document.getElementById('resultMessage').textContent =
                'The household registration for Pedro Reyes has been approved successfully.';

            openModal(resultModal);
        });

        // CONFIRM RETURN
        document.getElementById('confirmReturn').addEventListener('click', function () {

            closeModal(returnModal);

            resultAction = 'return';

            document.getElementById('resultIcon').className =
                'hm-modal-icon warning-icon';

            document.getElementById('resultIcon').innerHTML =
                '<i class="fa-solid fa-rotate-left"></i>';

            document.getElementById('resultTitle').textContent =
                'Registration Returned';

            document.getElementById('resultMessage').textContent =
                'The registration request has been returned to Ana Cruz — BHW for correction.';

            openModal(resultModal);
        });

        // FINISH REVIEW
        document.getElementById('finishReview').addEventListener('click', function () {

            closeModal(resultModal);

            // Return to the masterlist after the sample action.
            window.location.href = '/admin/household-records';
        });

        // CLOSE MODALS
        document.querySelectorAll('[data-close]').forEach(button => {
            button.addEventListener('click', function () {
                const modal = document.getElementById(this.dataset.close);

                if (modal) {
                    closeModal(modal);
                }
            });
        });

        // CLICK OUTSIDE MODAL
        document.querySelectorAll('.hm-modal-overlay').forEach(modal => {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal(modal);
                }
            });
        });

        // ESCAPE KEY
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.hm-modal-overlay.show').forEach(modal => {
                    closeModal(modal);
                });
            }
        });
    }

});
