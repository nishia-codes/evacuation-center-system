document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('adminSettingsApp');
    const tabs = Array.from(document.querySelectorAll('.set-tab[data-tab]'));
    const panels = Array.from(document.querySelectorAll('.set-card[role="tabpanel"]'));

    function activateTab(tabName, updateUrl = true) {
        tabs.forEach((tab) => {
            const isMatch = tab.dataset.tab === tabName;
            tab.classList.toggle('is-active', isMatch);
            tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });

        panels.forEach((panel) => {
            const isMatch = panel.id === `panel-${tabName}`;
            panel.classList.toggle('is-visible', isMatch);
        });

        if (updateUrl && window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            window.history.replaceState({}, '', url.toString());
        }
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            activateTab(tab.dataset.tab, true);
        });
    });

    if (app && app.dataset.activeTab) {
        activateTab(app.dataset.activeTab, false);
    }

    const purokContainer = document.getElementById('purokRowsContainer');

    function syncPurokState(container) {
        const cards = Array.from(container.querySelectorAll('.set-purok-card'));
        const singleLeft = cards.length <= 1;

        cards.forEach((card, idx) => {
            const num = idx + 1;
            card.dataset.purokIndex = String(idx);

            const badge = card.querySelector('.set-purok-badge');
            if (badge) badge.textContent = String(num);

            const keyInput = card.querySelector('input[name$="[key]"]');
            const titleInput = card.querySelector('.js-purok-title');
            const leaderInput = card.querySelector('.js-purok-leader');
            const removeBtn = card.querySelector('.js-remove-purok');

            if (keyInput) keyInput.name = `puroks[${idx}][key]`;
            if (titleInput) titleInput.name = `puroks[${idx}][title]`;
            if (leaderInput) leaderInput.name = `puroks[${idx}][leader]`;
            if (removeBtn) removeBtn.disabled = singleLeft;
        });
    }

    if (purokContainer) {
        syncPurokState(purokContainer);

        purokContainer.addEventListener('click', (e) => {
            const editBtn = e.target.closest('.js-edit-purok');
            if (editBtn) {
                const card = editBtn.closest('.set-purok-card');
                if (!card) return;

                const titleInput = card.querySelector('.js-purok-title');
                const leaderInput = card.querySelector('.js-purok-leader');
                const saveBtn = card.querySelector('.js-save-purok');

                if (titleInput) titleInput.readOnly = false;
                if (leaderInput) leaderInput.readOnly = false;
                if (saveBtn) saveBtn.disabled = false;
                if (titleInput) titleInput.focus();
                return;
            }

            const removeBtn = e.target.closest('.js-remove-purok');
            if (removeBtn) {
                const card = removeBtn.closest('.set-purok-card');
                const cards = purokContainer.querySelectorAll('.set-purok-card');
                if (cards.length <= 1 || !card) return;

                card.remove();
                syncPurokState(purokContainer);
            }
        });
    }

    const addPurokBtn = document.getElementById('addPurokBtn');
    if (addPurokBtn && purokContainer) {
        addPurokBtn.addEventListener('click', () => {
            const existingCards = purokContainer.querySelectorAll('.set-purok-card');
            const nextNum = existingCards.length + 1;
            const idx = existingCards.length;
            const defaultName = `Purok ${nextNum}`;

            const card = document.createElement('div');
            card.className = 'set-purok-card';
            card.dataset.purokIndex = String(idx);

            card.innerHTML = `
                <div class="set-purok-top">
                    <span class="set-purok-badge">${nextNum}</span>
                    <strong>${defaultName}</strong>
                    <span class="set-zone-pill">Active Zone</span>
                </div>
                <div class="set-purok-grid">
                    <div class="set-field">
                        <label>PUROK DISPLAY TITLE</label>
                        <input type="hidden" name="puroks[${idx}][key]" value="${defaultName}">
                        <input type="text"
                               name="puroks[${idx}][title]"
                               class="js-purok-title"
                               value="${defaultName}"
                               required>
                    </div>
                    <div class="set-field">
                        <label>ASSIGNED PUROK LEADER</label>
                        <input type="text"
                               name="puroks[${idx}][leader]"
                               class="js-purok-leader"
                               value="Unassigned">
                    </div>
                    <div class="set-field">
                        <label>REGISTERED POPULATION</label>
                        <input type="text" value="—" readonly>
                    </div>
                    <div class="set-purok-btns">
                        <button type="button" class="set-btn-edit js-edit-purok">Edit</button>
                        <button type="button" class="set-btn-remove js-remove-purok">Remove</button>
                        <button type="submit" class="set-btn-save js-save-purok">Save Changes</button>
                    </div>
                </div>
            `;

            purokContainer.appendChild(card);
            syncPurokState(purokContainer);

            const titleEl = card.querySelector('.js-purok-title');
            if (titleEl) titleEl.focus();
        });
    }
});