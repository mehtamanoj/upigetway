(function () {
    const header = document.querySelector('.site-header');
    const toggle = document.querySelector('.nav-toggle');
    if (toggle && header) {
        toggle.addEventListener('click', () => header.classList.toggle('open'));
    }

    const items = document.querySelectorAll('.step-item');
    const shots = document.querySelectorAll('.step-shot');
    if (items.length && shots.length) {
        let index = 0;
        const show = (next) => {
            index = next;
            items.forEach((item, i) => item.classList.toggle('active', i === index));
            shots.forEach((shot, i) => shot.classList.toggle('active', i === index));
        };
        items.forEach((item, i) => item.addEventListener('click', () => show(i)));
        setInterval(() => show((index + 1) % items.length), 4000);
    }

    const news = document.querySelector('.news-form');
    if (news) {
        news.addEventListener('submit', (event) => {
            event.preventDefault();
            const button = news.querySelector('button');
            if (button) button.textContent = 'Subscribed';
        });
    }
})();
