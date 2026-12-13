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
    const relationshipOptions = JSON.parse(form.dataset.relationships || '[]');
    const minAllowedBirthdate = '1880-01-01';
    const maxAllowedBirthdate = new Date().toISOString().split('T')[0];

    function announce(message) {
        if (liveRegion) {
            liveRegion.textContent = message;
        }
    }

    function autoFillAddress() {
        if (!purokSelect || !addressInput) {
            return;
        }
        const selectedPurok = purokSelect.value.trim();
        if (!selectedPurok) {
            return;
        }
        addressInput.value = [selectedPurok, barangayName, barangayAddress].filter(Boolean).join(', ');
    }

    function syncHeadIntoFirstMember() {
        if (!headNameInput || !membersContainer) {
            return;
        }
        const firstName = membersContainer.querySelector('[data-member-index="0"] .js-member-name');
        const firstContact = membersContainer.querySelector('[data-member-index="0"] .js-member-contact');
        const firstEmergency = membersContainer.querySelector('[data-member-index="0"] .js-member-emergency');

        if (firstName) {
            firstName.value = headNameInput.value;
            firstName.readOnly = true;
        }
        if (firstContact && contactInput && !firstContact.dataset.userEdited) {
            firstContact.value = contactInput.value;
        }
        if (firstEmergency) {
            firstEmergency.value = headNameInput.value;
        }
    }

    if (purokSelect) {
        purokSelect.addEventListener('change', () => {
            autoFillAddress();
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

    function buildRelationshipSelect(index, isHead) {
        if (isHead) {
            return `
                <input type="hidden" name="members[${index}][relationship]" value="Household Head">
                <input type="text" id="member_${index}_relationship" class="hh-input" value="Household Head" readonly>
            `;
        }

        const optionsHtml = relationshipOptions
            .filter((rel) => rel !== 'Household Head')
            .map((rel) => `<option value="${rel.replace(/"/g, '&quot;')}">${rel}</option>`)
            .join('');

        return `
            <select id="member_${index}_relationship" name="members[${index}][relationship]" class="hh-select" required>
                <option value="">Select Relationship</option>
                ${optionsHtml}
            </select>
        `;
    }

    function buildMemberCard(index) {
        const isHead = index === 0;
        const headName = headNameInput ? headNameInput.value : '';
        const headContact = contactInput ? contactInput.value : '';

        const card = document.createElement('section');
        card.className = 'hh-member-card';
        card.dataset.memberIndex = String(index);
        card.setAttribute('aria-label', isHead ? 'Family Member 1 (Household Head)' : `Family Member ${index + 1}`);

        const vulnHtml = vulnerabilityOptions.map((vuln, vIdx) => {
            const id = `member_${index}_vuln_${vIdx}`;
            return `
                <label class="hh-vuln-item" for="${id}">
                    <input type="checkbox" id="${id}" name="members[${index}][vulnerability][]" value="${vuln.replace(/"/g, '&quot;')}">
                    <span>${vuln}</span>
                </label>
            `;
        }).join('');

        card.innerHTML = `
            <div class="hh-member-header">
                <h3 style="margin:0;font-size:0.95rem;font-weight:700;">${isHead ? 'Member #1 — Household Head (Auto-Filled)' : `Member #${index + 1}`}</h3>
                ${!isHead ? `<button type="button" class="hh-btn hh-btn-danger js-remove-member">Remove</button>` : `<input type="hidden" name="members[0][is_household_head]" value="1">`}
            </div>
            <div class="hh-grid-3">
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_name">Full Name <span class="hh-required">*</span></label>
                    <input type="text" id="member_${index}_name" name="members[${index}][name]" class="hh-input js-member-name" value="${isHead ? headName.replace(/"/g, '&quot;') : ''}" ${isHead ? 'readonly' : ''} required>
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
                    <label class="hh-label" for="member_${index}_birthdate">Birthdate <span class="hh-required">*</span></label>
                    <input type="date" id="member_${index}_birthdate" name="members[${index}][birthdate]" class="hh-input" min="${minAllowedBirthdate}" max="${maxAllowedBirthdate}" required>
                    <span class="hh-help">Year range: 1880 to present</span>
                </div>
            </div>
            <div class="hh-grid-3">
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_relationship">Relationship to Head <span class="hh-required">*</span></label>
                    ${buildRelationshipSelect(index, isHead)}
                </div>
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_contact">Contact Number</label>
                    <input type="text" id="member_${index}_contact" name="members[${index}][contact_number]" class="hh-input js-member-contact" value="${headContact.replace(/"/g, '&quot;')}" maxlength="11">
                </div>
                <div class="hh-field">
                    <label class="hh-label" for="member_${index}_emergency">Contact Person</label>
                    <input type="text" id="member_${index}_emergency" name="members[${index}][emergency_contact_name]" class="hh-input js-member-emergency" value="${headName.replace(/"/g, '&quot;')}">
                </div>
            </div>
            <div class="hh-field">
                <span class="hh-label">Vulnerabilities</span>
                <div class="hh-vuln-grid">${vulnHtml}</div>
            </div>
            <div class="hh-field" style="margin-bottom:0;">
                <label class="hh-label" for="member_${index}_health">Health Concern / Medical Notes</label>
                <input type="text" id="member_${index}_health" name="members[${index}][health_concern]" class="hh-input">
            </div>
        `;

        const removeBtn = card.querySelector('.js-remove-member');
        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                card.remove();
                reindexMembers();
                announce('Family member removed');
            });
        }

        const memContact = card.querySelector('.js-member-contact');
        if (memContact) {
            memContact.addEventListener('input', () => {
                memContact.dataset.userEdited = '1';
            });
        }

        return card;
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
            const nextIdx = membersContainer.querySelectorAll('.hh-member-card').length;
            const row = buildMemberCard(nextIdx);
            membersContainer.appendChild(row);
            const nameInput = row.querySelector('.js-member-name');
            if (nameInput) {
                nameInput.focus();
            }
            announce(`Added family member ${nextIdx + 1}`);
        });
    }

    syncHeadIntoFirstMember();
});