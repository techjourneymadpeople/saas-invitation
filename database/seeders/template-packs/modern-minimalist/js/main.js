document.addEventListener('DOMContentLoaded', () => {
    const btn = document.querySelector('.mm-btn');
    const target = document.getElementById('mm-content');
    if (btn && target) {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth' });
        });
    }
});
