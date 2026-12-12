document.addEventListener('DOMContentLoaded', () => {
    const btn = document.querySelector('.is-btn');
    const target = document.getElementById('is-content');
    if (btn && target) {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth' });
        });
    }
});
