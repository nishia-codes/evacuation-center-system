document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('recordModal');
    const openBtn = document.getElementById('openRecordModal');
    const form = document.getElementById('evacuationForm');
    const householdSelect = document.getElementById('household_id');
    const membersList = document.getElementById('householdMembersList');
    const selectedCountEl = document.getElementById('selectedMemberCount');
    const headPresentCheckbox = document.getElementById('household_head_present');
    const representativeGroup = document.getElementById('representativeGroup');
    const representativeSelect = document.getElementById('representative_member_id');

    let currentMembers = [];
    let allHouseholdOptions = [];
    let purokFilterEl = null;
    let searchFilterEl = null;

    function openModal() {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        const modalBody = modal.querySelector('.evac-modal-body');
        if (modalBody) {
            modalBody.scrollTop = 0;
        }

        const focusTarget = searchFilterEl || modal.querySelector('select, input, button:not([data-close-modal])');
        if (focusTarget) {
            focusTarget.focus();
        }
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (openBtn) {
            openBtn.focus();
        }
    }

    if (openBtn) {
        openBtn.addEventListener('click', openModal);
    }

    if (modal) {
        modal.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    }

    function extractPurokFromLabel(text) {
        const match = text.match(/-\s*(Purok\s+[A-Za-z0-9\- ]+)$/i);
        return match ? match[1].trim() : '';
    }

    function initHouseholdLookupControls() {
        if (!householdSelect) return;

        const parentGroup = householdSelect.closest('.form-group');
        if (!parentGroup) return;

        allHouseholdOptions = Array.from(householdSelect.options)
            .filter((opt) => opt.value !== '')
            .map((opt) => {
                const rawText = opt.textContent.trim();
                const purok = extractPurokFromLabel(rawText);
                return {
                    value: opt.value,
                    text: rawText,
                    purok,
                    searchText: rawText.toLowerCase(),
                    membersJson: opt.dataset.members || '[]',
                };
            });

        const uniquePuroks = Array.from(
            new Set(allHouseholdOptions.map((item) => item.purok).filter(Boolean))
        ).sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));

        const lookupBar = document.createElement('div');
        lookupBar.className = 'hh-lookup-bar';
        lookupBar.style.cssText = 'display:grid;grid-template-columns:180px 1fr;gap:0.45rem;margin-bottom:0.35rem;';

        purokFilterEl = document.createElement('select');
        purokFilterEl.setAttribute('aria-label', 'Filter households by Purok');
        purokFilterEl.innerHTML =
            '<option value="">All Puroks</option>' +
            uniquePuroks
                .map((p) => `<option value="${p.replace(/"/g, '&quot;')}">${p}</option>`)
                .join('');

        searchFilterEl = document.createElement('input');
        searchFilterEl.type = 'search';
        searchFilterEl.placeholder = 'Quick search family head or household #...';
        searchFilterEl.setAttribute('aria-label', 'Search family head or household number');

        lookupBar.appendChild(purokFilterEl);
        lookupBar.appendChild(searchFilterEl);

        householdSelect.parentNode.insertBefore(lookupBar, householdSelect);

        purokFilterEl.addEventListener('change', () => applyHouseholdFilter(false));
        searchFilterEl.addEventListener('input', () => applyHouseholdFilter(true));
    }

    function applyHouseholdFilter(autoSelectSingle = false) {
        if (!householdSelect) return;

        const selectedPurok = purokFilterEl ? purokFilterEl.value.trim() : '';
        const query = searchFilterEl ? searchFilterEl.value.trim().toLowerCase() : '';
        const previousSelection = householdSelect.value;

        const filtered = allHouseholdOptions.filter((item) => {
            const matchesPurok = !selectedPurok || item.purok === selectedPurok;
            const matchesQuery = !query || item.searchText.includes(query);
            return matchesPurok && matchesQuery;
        });

        householdSelect.innerHTML = '';

        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = filtered.length
            ? `Select registered household (${filtered.length} shown)`
            : 'No matching households found';
        householdSelect.appendChild(placeholderOpt);

        filtered.forEach((item) => {
            const opt = document.createElement('option');
            opt.value = item.value;
            opt.textContent = item.text;
            opt.dataset.members = item.membersJson;
            householdSelect.appendChild(opt);
        });

        if (autoSelectSingle && filtered.length === 1) {
            householdSelect.value = filtered[0].value;
        } else if (filtered.some((item) => item.value === previousSelection)) {
            householdSelect.value = previousSelection;
        } else {
            householdSelect.value = '';
        }

        renderMembers();
    }

    function refreshRepresentativeOptions() {
        if (!representativeSelect) return;
        const isHeadPresent = headPresentCheckbox ? headPresentCheckbox.checked : true;

        if (isHeadPresent) {
            representativeSelect.innerHTML = '<option value="">Not required (Family head present)</option>';
            representativeSelect.value = '';
            representativeSelect.required = false;
            return;
        }

        const previousVal = representativeSelect.value;
        representativeSelect.innerHTML = '<option value="">Select present representative</option>';

        const checkedIds = new Set(
            Array.from(membersList ? membersList.querySelectorAll('.js-member-present:checked') : [])
                .map((cb) => String(cb.value))
        );

        const candidates = currentMembers.filter((m, idx) => {
            const isHead = Boolean(m.is_head) || idx === 0;
            if (isHead) return false;
            if (checkedIds.size > 0 && !checkedIds.has(String(m.id))) return false;
            return true;
        });

        candidates.forEach((m) => {
            const opt = document.createElement('option');
            opt.value = String(m.id);
            opt.textContent = `${m.name} (${m.relationship || 'Member'})`;
            if (String(m.id) === String(previousVal)) {
                opt.selected = true;
            }
            representativeSelect.appendChild(opt);
        });

        representativeSelect.required = candidates.length > 0;
    }

    function updateMemberAbsenceStates() {
        if (!membersList) return;
        const cards = Array.from(membersList.querySelectorAll('.member-card'));
        let selectedCount = 0;

        cards.forEach((card) => {
            const cb = card.querySelector('.js-member-present');
            const absenceBox = card.querySelector('.member-absence-box');
            const absenceInput = card.querySelector('.js-absence-reason');
            const isPresent = cb ? cb.checked : false;

            if (isPresent) {
                selectedCount++;
                card.classList.remove('is-absent');
                if (absenceBox) absenceBox.hidden = true;
                if (absenceInput) absenceInput.required = false;
            } else {
                card.classList.add('is-absent');
                if (absenceBox) absenceBox.hidden = false;
                if (absenceInput) absenceInput.required = false;
            }
        });

        if (selectedCountEl) {
            selectedCountEl.textContent = `${selectedCount} member(s) selected`;
        }

        refreshRepresentativeOptions();
    }

    function syncHeadPresenceAndRepresentative() {
        const isHeadPresent = headPresentCheckbox ? headPresentCheckbox.checked : true;

        if (representativeGroup && representativeSelect) {
            representativeGroup.hidden = isHeadPresent;
            if (isHeadPresent) {
                representativeSelect.value = '';
                representativeSelect.required = false;
            }
        }

        if (membersList) {
            const headCard = membersList.querySelector('.member-card[data-is-head="1"]');
            if (headCard) {
                const headCheckbox = headCard.querySelector('.js-member-present');
                if (headCheckbox && headCheckbox.checked !== isHeadPresent) {
                    headCheckbox.checked = isHeadPresent;
                }
            }
            updateMemberAbsenceStates();
        } else {
            refreshRepresentativeOptions();
        }
    }

    function renderMembers() {
        if (!householdSelect || !membersList) return;
        const selectedOption = householdSelect.options[householdSelect.selectedIndex];
        currentMembers = [];

        if (!selectedOption || !selectedOption.value) {
            membersList.innerHTML = '<p class="member-placeholder">Select a household first.</p>';
            if (selectedCountEl) selectedCountEl.textContent = '0 selected';
            refreshRepresentativeOptions();
            return;
        }

        try {
            currentMembers = JSON.parse(selectedOption.dataset.members || '[]');
        } catch (err) {
            currentMembers = [];
        }

        if (!currentMembers.length) {
            membersList.innerHTML = '<p class="member-placeholder">No family members found for this household.</p>';
            if (selectedCountEl) selectedCountEl.textContent = '0 selected';
            refreshRepresentativeOptions();
            return;
        }

        const isHeadPresent = headPresentCheckbox ? headPresentCheckbox.checked : true;
        membersList.innerHTML = '';

        currentMembers.forEach((member, idx) => {
            const isHead = Boolean(member.is_head) || idx === 0;
            const defaultChecked = isHead ? isHeadPresent : true;

            const card = document.createElement('div');
            card.className = 'member-card';
            card.dataset.isHead = isHead ? '1' : '0';

            card.innerHTML = `
                <div class="member-card-top">
                    <input type="checkbox"
                           class="js-member-present"
                           id="evac_member_${member.id}"
                           name="present_member_ids[]"
                           value="${member.id}"
                           ${defaultChecked ? 'checked' : ''}>
                    <label for="evac_member_${member.id}">${member.name}</label>
                </div>
                <div class="member-meta">${member.relationship || (isHead ? 'Household Head' : 'Member')}</div>
                ${member.vulnerability ? `<div class="member-vuln">Vulnerability: ${member.vulnerability}</div>` : ''}
                ${member.health_concern ? `<div class="member-meta">Health concern: ${member.health_concern}</div>` : ''}
                <div class="member-absence-box" ${defaultChecked ? 'hidden' : ''}>
                    <input type="text"
                           class="js-absence-reason"
                           name="absence_reasons[${member.id}]"
                           placeholder="Reason for absence (if not present)">
                </div>
            `;

            const cb = card.querySelector('.js-member-present');
            if (cb) {
                cb.addEventListener('change', () => {
                    if (isHead && headPresentCheckbox) {
                        headPresentCheckbox.checked = cb.checked;
                        syncHeadPresenceAndRepresentative();
                    } else {
                        updateMemberAbsenceStates();
                    }
                });
            }

            membersList.appendChild(card);
        });

        updateMemberAbsenceStates();
    }

    initHouseholdLookupControls();

    if (householdSelect) {
        householdSelect.addEventListener('change', renderMembers);
    }

    if (headPresentCheckbox) {
        headPresentCheckbox.addEventListener('change', syncHeadPresenceAndRepresentative);
    }

    if (form) {
        form.addEventListener('submit', (e) => {
            if (representativeGroup && representativeGroup.hidden && representativeSelect) {
                representativeSelect.required = false;
            }
            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
            }
        });
    }

    syncHeadPresenceAndRepresentative();
    if (householdSelect && householdSelect.value) {
        renderMembers();
    }
});