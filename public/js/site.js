(function () {
    const header = document.querySelector('.site-header');
    const toggle = document.querySelector('.nav-toggle');
    if (toggle && header) {
        toggle.addEventListener('click', () => header.classList.toggle('open'));
    }

    const onScroll = () => {
        if (!header) return;
        header.classList.toggle('is-scrolled', window.scrollY > 100);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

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

    const frames = document.querySelectorAll('.hero-frame');
    if (frames.length) {
        let frameIndex = 0;
        setInterval(() => {
            frames[frameIndex].classList.remove('active');
            frameIndex = (frameIndex + 1) % frames.length;
            frames[frameIndex].classList.add('active');
        }, 3500);
    }

    document.querySelectorAll('[data-pass-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.getAttribute('data-pass-toggle'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.classList.toggle('is-shown', input.type === 'text');
        });
    });

    const register = document.querySelector('[data-register]');
    if (register) {
        const details = register.querySelector('[data-step="details"]');
        const secret = register.querySelector('[data-step="password"]');
        const next = register.querySelector('[data-next]');
        const captchaImg = register.querySelector('[data-captcha-img]');
        const captchaUrl = captchaImg.getAttribute('src');
        const field = (id) => register.querySelector('#' + id);
        let step = 'details';
        secret.hidden = true;

        const refreshCaptcha = () => {
            captchaImg.src = captchaUrl + '?_=' + Date.now();
            field('captcha').value = '';
        };
        register.querySelector('[data-captcha-refresh]').addEventListener('click', refreshCaptcha);
        captchaImg.addEventListener('click', refreshCaptcha);

        const clearErrors = (scope) => scope.querySelectorAll('.reg-error').forEach((el) => el.remove());
        const showError = (id, message) => {
            const input = field(id);
            if (!input) return;
            const holder = input.closest('.reg-field') || input.closest('.reg-terms');
            holder.querySelector('.reg-error')?.remove();
            const error = document.createElement('span');
            error.className = 'reg-error';
            error.textContent = message;
            holder.appendChild(error);
        };
        const run = (scope, checks) => {
            clearErrors(scope);
            let first = null;
            Object.entries(checks).forEach(([id, message]) => {
                if (!message) return;
                showError(id, message);
                first = first || field(id);
            });
            first?.focus();
            return !first;
        };
        register.addEventListener('input', (event) => {
            (event.target.closest('.reg-field') || event.target.closest('.reg-terms'))?.querySelector('.reg-error')?.remove();
        });

        register.addEventListener('submit', async (event) => {
            if (step === 'password') {
                const pass = field('password').value;
                const confirm = field('password_confirmation').value;
                const ok = run(secret, {
                    password: !pass ? 'Please provide a password' : pass.length < 8 ? 'Your password must be at least 8 characters long' : '',
                    password_confirmation: !confirm ? 'Please provide a password' : confirm.length < 8 ? 'Your password must be at least 8 characters long' : confirm !== pass ? 'Please enter the same password as above' : '',
                });
                if (!ok) event.preventDefault();
                return;
            }
            event.preventDefault();
            const name = field('name').value.trim();
            const mobile = field('mobile').value.trim();
            const email = field('email');
            const captcha = field('captcha').value.trim();
            const ok = run(details, {
                name: !name ? 'Please enter your Name' : '',
                mobile: !mobile ? 'Please enter a Mobile no' : !/^\d{10}$/.test(mobile) ? 'Your Mobile No must consist of 10 digits' : '',
                email: !email.value.trim() || !email.checkValidity() ? 'Please enter a valid Email address' : '',
                captcha: !captcha ? 'Please enter a captcha.' : captcha.length !== 5 ? 'Your captcha must consist of 5 characters' : '',
                terms: field('terms').checked ? '' : 'You must agree to the Service terms!',
            });
            if (!ok) return;
            next.disabled = true;
            next.textContent = 'Please wait...';
            try {
                const response = await fetch(register.dataset.check, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': register.querySelector('[name="_token"]').value },
                    body: JSON.stringify({ name, mobile, email: email.value.trim(), captcha }),
                });
                if (response.ok) {
                    document.querySelector('.auth-form-wrap > .errors')?.remove();
                    step = 'password';
                    details.hidden = true;
                    secret.hidden = false;
                    field('password').focus();
                    return;
                }
                const body = await response.json().catch(() => ({}));
                refreshCaptcha();
                const errors = body.errors || { captcha: [response.status === 429 ? 'Too many attempts. Please wait a minute.' : 'Sorry, something went wrong, please try again.'] };
                Object.entries(errors).forEach(([id, messages]) => showError(id, messages[0]));
            } catch (error) {
                showError('captcha', 'Sorry, something went wrong, please try again.');
            } finally {
                next.disabled = false;
                next.textContent = 'Register';
            }
        });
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
