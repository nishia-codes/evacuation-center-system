document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('eventDetailsApp');
    if (!app) return;

    const tabs = Array.from(app.querySelectorAll('[role="tab"][data-tab]'));
    const panels = Array.from(app.querySelectorAll('[role="tabpanel"]'));

    function activateTab(tabKey, focusTab = false, syncUrl = true) {
        const targetTab = tabs.find((t) => t.dataset.tab === tabKey) || tabs[0];
        if (!targetTab) return;

        const activeKey = targetTab.dataset.tab;

        tabs.forEach((tab) => {
            const selected = tab.dataset.tab === activeKey;
            tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            tab.setAttribute('tabindex', selected ? '0' : '-1');
            tab.classList.toggle('is-selected', selected);
        });

        panels.forEach((panel) => {
            const matches = panel.id === `panel-${activeKey}`;
            panel.classList.toggle('is-active', matches);
            panel.hidden = !matches;
        });

        if (focusTab) {
            targetTab.focus();
        }

        if (syncUrl && window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', activeKey);
            window.history.replaceState({}, '', url.toString());
        }
    }

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            activateTab(tab.dataset.tab, false, true);
        });

        tab.addEventListener('keydown', (e) => {
            let nextIndex = null;
            if (e.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (e.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (e.key === 'Home') {
                nextIndex = 0;
            } else if (e.key === 'End') {
                nextIndex = tabs.length - 1;
            }

            if (nextIndex !== null) {
                e.preventDefault();
                activateTab(tabs[nextIndex].dataset.tab, true, true);
            }
        });
    });

    activateTab(app.dataset.activeTab || 'affected-areas', false, false);

    // Filter affected areas by purok name, status, and barangay
    const searchInput = document.getElementById('areaSearchInput');
    const statusFilter = document.getElementById('areaStatusFilter');
    const barangayFilter = document.getElementById('areaBarangayFilter');
    const areaCards = Array.from(app.querySelectorAll('.evd-area-card'));
    const noMatchMsg = document.getElementById('noMatchingAreasMsg');

    function filterAreas() {
        const term = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const statusVal = (statusFilter ? statusFilter.value : 'all').toLowerCase();
        const brgyVal = (barangayFilter ? barangayFilter.value : 'all').toLowerCase();

        let visibleCount = 0;

        areaCards.forEach((card) => {
            const name = (card.dataset.areaName || '').toLowerCase();
            const status = (card.dataset.areaStatus || '').toLowerCase();
            const brgy = (card.dataset.areaBarangay || '').toLowerCase();

            const show =
                (!term || name.includes(term)) &&
                (statusVal === 'all' || status.includes(statusVal)) &&
                (brgyVal === 'all' || brgy.includes(brgyVal));

            card.hidden = !show;
            if (show) visibleCount++;
        });

        if (noMatchMsg) {
            noMatchMsg.hidden = visibleCount > 0 || areaCards.length === 0;
        }
    }

    if (searchInput) searchInput.addEventListener('input', filterAreas);
    if (statusFilter) statusFilter.addEventListener('change', filterAreas);
    if (barangayFilter) barangayFilter.addEventListener('change', filterAreas);

    // Inline edit & fallback row removal for affected areas
    const inlineEditor = document.getElementById('areaInlineEditor');
    const editForm = document.getElementById('editAreaForm');
    const editAreaName = document.getElementById('editAreaName');
    const editAreaStatus = document.getElementById('editAreaStatus');
    const cancelEditBtn = document.getElementById('cancelEditAreaBtn');
    const baseActionTemplate = editForm ? editForm.getAttribute('action') : '';

    app.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.js-open-edit-area');
        if (editBtn && inlineEditor && editForm) {
            const areaId = editBtn.dataset.areaId || '';
            const areaName = editBtn.dataset.areaName || '';
            const areaStatus = editBtn.dataset.areaStatus || 'Affected';

            if (baseActionTemplate && areaId) {
                editForm.setAttribute(
                    'action',
                    baseActionTemplate.replace('__AREA_ID__', encodeURIComponent(areaId))
                );
            }
            if (editAreaName) editAreaName.value = areaName;
            if (editAreaStatus) {
                const match = Array.from(editAreaStatus.options).find(
                    (opt) => opt.value.toLowerCase() === areaStatus.toLowerCase()
                );
                editAreaStatus.value = match ? match.value : 'Affected';
            }

            inlineEditor.hidden = false;
            if (editAreaName) editAreaName.focus();
            return;
        }

        const removeBtn = e.target.closest('.js-remove-area-row');
        if (removeBtn) {
            const card = removeBtn.closest('.evd-area-card');
            if (card) {
                card.remove();
                filterAreas();
            }
        }
    });

    if (cancelEditBtn && inlineEditor) {
        cancelEditBtn.addEventListener('click', () => {
            inlineEditor.hidden = true;
        });
    }
});