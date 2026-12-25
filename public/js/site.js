(function () {
    const header = document.querySelector('.site-header');
    const toggle = document.querySelector('.nav-toggle');
    if (toggle && header) {
        toggle.addEventListener('click', () => header.classList.toggle('open'));
    }

    const items = document.querySelectorAll('.step-item');
    const cards = document.querySelectorAll('.step-card');
    if (items.length && cards.length) {
        let index = 0;
        const show = (next) => {
            index = next;
            items.forEach((item, i) => item.classList.toggle('active', i === index));
            cards.forEach((card, i) => card.classList.toggle('active', i === index));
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
