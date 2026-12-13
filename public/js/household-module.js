document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('householdForm');
    if (!form) {
        return;
    }

    const purokSelect = document.getElementById('purok');
    const addressInput = document.getElementById('complete_address');
    const headNameInput = document.getElementById('household_head_name');
    const contactInput = document.getElementById('contact_number');
    const codeInput = document.getElementById('household_code');
    const membersContainer = document.getElementById('membersContainer');
    const addMemberBtn = document.getElementById('addMemberBtn');
    const liveRegion = document.getElementById('hhLiveAnnouncer');

    const barangayName = form.dataset.barangayName || '';
    const barangayAddress = form.dataset.barangayAddress || '';
    const vulnerabilityOptions = JSON.parse(form.dataset.vulnerabilities || '[]');
    const maxAllowedBirthdate = new Date().toISOString().split('T')[0];

    function announce(message) {
        if (liveRegion) {
            liveRegion.textContent = message;
        }
    }

    function buildAddressFromPurok() {
        if (!purokSelect || !addressInput) {
            return;
        }
        const selectedPurok = purokSelect.value.trim();
        if (!selectedPurok) {
            return;
        }
        const parts = [selectedPurok, barangayName, barangayAddress].filter(Boolean);
        addressInput.value = parts.join(', ');
    }

    function syncHeadIntoFirstMember() {
        if (!headNameInput || !membersContainer) {
            return;
        }
        const firstMemberNameInput = membersContainer.querySelector('[data-member-index="0"] .js-member-name');
        const firstMemberContactInput = membersContainer.querySelector('[data-member-index="0"] .js-member-contact');
        const firstMemberEmergencyInput = membersContainer.querySelector('[data-member-index="0"] .js-member-emergency');

        if (firstMemberNameInput) {
            firstMemberNameInput.value = headNameInput.value;
            firstMemberNameInput.readOnly = true;
        }
        if (firstMemberContactInput && contactInput && !firstMemberContactInput.dataset.userEdited) {
            firstMemberContactInput.value = contactInput.value;
        }
        if (firstMemberEmergencyInput) {
            firstMemberEmergencyInput.value = headNameInput.value;
        }
    }

    if (purokSelect) {
        purokSelect.addEventListener('change', () => {
            buildAddressFromPurok();
            announce(`Address updated for ${purokSelect.value}`);
        });
    }

    if (headNameInput) {
        headNameInput.addEventListener('input', syncHeadIntoFirstMember);
    }

    if (contactInput) {
        contactInput.addEventListener('input', () => {
            contactInput.value = contactInput.value.replace(/\D/g, '').slice(0, 11);
            syncHeadIntoFirstMember();
        });
    }

    if (codeInput) {
        codeInput.addEventListener('input', () => {
            codeInput.value = codeInput.value.toUpperCase().replace(/[^A-Z0-9\-]/g, '');
        });
    }

    function createMemberRow(index) {
        const isHead = index === 0;
        const headName = headNameInput ? headNameInput.value : '';
        const headContact = contactInput ? contactInput.value : '';

        const wrapper = document.createElement('section');
        wrapper.className = 'hh-member-card';
        wrapper.dataset.memberIndex = String(index);
        wrapper.setAttribute('aria-label', isHead ? 'Family Member 1 (Household Head)' : `Family Member ${index + 1}`);

        const vulnCheckboxes = vulnerabilityOptions.map((vuln, vIdx) => {
            const cbId = `member_${index}_vuln_${vIdx}`;
            return `
                <label class="hh-vuln-item" for="${cbId}">
                    <input
                        type="checkbox"
                        id="${cbId}"
                        name="members[${index}][vulnerability][]"
                        value="${vuln.replace(/"/g, '&quot;')}"
                    >
                    <span>${vuln}</span>
                </label>
            `;
        }).join('');

        wrapper.innerHTML = `
            <div class="hh-member-header">
                <h3 style="margin:0;font-size:1.05rem;">
                    ${isHead ? 'Member #1 — Household Head (Auto-Filled)' : `Member #${index + 1}`}
                </h3>
                ${!isHead ? `<button type="button" class="hh-btn hh-btn-danger js-remove-member">Remove Member</button>` : `<input type="hidden" name="members[0][is_household_head]" value="1">`}
            </div>
            <div class="hh-grid-3">
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_name">Full Name <span class="hh-required">*</span></label>
                    <input
                        type="text"
                        id="member_${index}_name"
                        name="members[${index}][name]"
                        class="hh-input js-member-name"
                        value="${isHead ? headName.replace(/"/g, '&quot;') : ''}"
                        ${isHead ? 'readonly' : ''}
                        required
                    >
                </div>
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_sex">Sex <span class="hh-required">*</span></label>
                    <select id="member_${index}_sex" name="members[${index}][sex]" class="hh-select" required>
                        <option value="">Select Sex</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_birthdate">Birthdate (1890–Present) <span class="hh-required">*</span></label>
                    <input
                        type="date"
                        id="member_${index}_birthdate"
                        name="members[${index}][birthdate]"
                        class="hh-input"
                        min="1890-01-01"
                        max="${maxAllowedBirthdate}"
                        required
                    >
                </div>
            </div>
            <div class="hh-grid-3">
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_relationship">Relationship to Head <span class="hh-required">*</span></label>
                    <input
                        type="text"
                        id="member_${index}_relationship"
                        name="members[${index}][relationship]"
                        class="hh-input"
                        value="${isHead ? 'Household Head' : ''}"
                        ${isHead ? 'readonly' : 'placeholder="e.g., Spouse, Son, Daughter, Parent"'}
                        required
                    >
                </div>
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_contact">Contact Number</label>
                    <input
                        type="text"
                        id="member_${index}_contact"
                        name="members[${index}][contact_number]"
                        class="hh-input js-member-contact"
                        value="${headContact.replace(/"/g, '&quot;')}"
                        maxlength="11"
                    >
                </div>
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_emergency">Contact Person (Defaults to Head)</label>
                    <input
                        type="text"
                        id="member_${index}_emergency"
                        name="members[${index}][emergency_contact_name]"
                        class="hh-input js-member-emergency"
                        value="${headName.replace(/"/g, '&quot;')}"
                    >
                </div>
            </div>
            <div class="hh-field">
                <span class="hh-label">Vulnerabilities (Select all applicable)</span>
                <div class="hh-vuln-grid">${vulnCheckboxes}</div>
            </div>
            <div class="hh-field" style="margin-bottom:0;">
                <label class="hh-label" for="member_${index}_health">Health Concern / Medical Notes</label>
                <input
                    type="text"
                    id="member_${index}_health"
                    name="members[${index}][health_concern]"
                    class="hh-input"
                    placeholder="Optional medical notes or maintenance needs"
                >
            </div>
        `;

        const removeBtn = wrapper.querySelector('.js-remove-member');
        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                wrapper.remove();
                reindexMembers();
                announce('Family member removed');
            });
        }

        const memContact = wrapper.querySelector('.js-member-contact');
        if (memContact) {
            memContact.addEventListener('input', () => {
                memContact.dataset.userEdited = '1';
            });
        }

        return wrapper;
    }

    function reindexMembers() {
        const cards = Array.from(membersContainer.querySelectorAll('.hh-member-card'));
        cards.forEach((card, idx) => {
            card.dataset.memberIndex = String(idx);
            const heading = card.querySelector('h3');
            if (heading) {
                heading.textContent = idx === 0 ? 'Member #1 — Household Head (Auto-Filled)' : `Member #${idx + 1}`;
            }
            card.querySelectorAll('[name^="members["]').forEach((el) => {
                el.name = el.name.replace(/^members\[\d+\]/, `members[${idx}]`);
                if (el.id) {
                    el.id = el.id.replace(/^member_\d+_/, `member_${idx}_`);
                }
            });
            card.querySelectorAll('label[for^="member_"]').forEach((lbl) => {
                lbl.htmlFor = lbl.htmlFor.replace(/^member_\d+_/, `member_${idx}_`);
            });
        });
    }

    if (addMemberBtn && membersContainer) {
        addMemberBtn.addEventListener('click', () => {
            const nextIndex = membersContainer.querySelectorAll('.hh-member-card').length;
            const row = createMemberRow(nextIndex);
            membersContainer.appendChild(row);
            const nameField = row.querySelector('.js-member-name');
            if (nameField) {
                nameField.focus();
            }
            announce(`Added family member number ${nextIndex + 1}`);
        });
    }

    syncHeadIntoFirstMember();
});