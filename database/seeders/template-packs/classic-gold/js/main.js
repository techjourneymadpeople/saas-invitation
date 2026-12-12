document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('invitation-data');
    if (dataEl) {
        try {
            window.__INVITATION_DATA__ = JSON.parse(dataEl.textContent || '{}');
        } catch (e) {
            window.__INVITATION_DATA__ = {};
        }
    }

    const openBtn = document.querySelector('.cg-btn-open');
    const contentEl = document.getElementById('cg-content');
    if (openBtn && contentEl) {
        openBtn.addEventListener('click', (e) => {
            e.preventDefault();
            contentEl.scrollIntoView({ behavior: 'smooth' });
        });
    }
});
