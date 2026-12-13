document.addEventListener('DOMContentLoaded', () => {
    const printBtn = document.getElementById('printReportBtn');
    if (printBtn) {
        printBtn.addEventListener('click', () => {
            window.print();
        });
    }

    const fills = document.querySelectorAll('.rep-cap-fill[data-width]');
    fills.forEach((fill) => {
        const target = Math.max(0, Math.min(100, Number(fill.dataset.width || 0)));
        fill.style.width = '0%';
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                fill.style.width = `${target}%`;
            });
        });
    });
});