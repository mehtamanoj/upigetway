(function () {
    const shell = document.getElementById('panelShell');
    if (!shell) return;

    const close = () => shell.classList.remove('side-open');

    document.querySelectorAll('[data-toggle-side]').forEach((btn) => {
        btn.addEventListener('click', () => {
            shell.classList.toggle('side-open');
        });
    });
    const sideNav = document.querySelector('.side-nav');
    if (sideNav) {
        const thumb = document.createElement('div');
        thumb.className = 'side-scroll';
        sideNav.parentElement.appendChild(thumb);
        let hideTimer;
        sideNav.addEventListener('scroll', () => {
            const view = sideNav.clientHeight;
            const total = sideNav.scrollHeight;
            if (total <= view) return;
            const size = Math.max(25, view * view / total);
            thumb.style.height = size + 'px';
            thumb.style.transform = 'translateY(' + (sideNav.scrollTop / (total - view)) * (view - size) + 'px)';
            thumb.classList.add('visible');
            clearTimeout(hideTimer);
            hideTimer = setTimeout(() => thumb.classList.remove('visible'), 1000);
        }, { passive: true });
    }
    document.querySelectorAll('.side-nav a').forEach((link) => {
        link.addEventListener('click', close);
    });
    document.querySelectorAll('[data-close-side]').forEach((el) => {
        el.addEventListener('click', close);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
    });

    const userMenu = document.querySelector('[data-user-menu]');
    const userToggle = document.querySelector('[data-user-toggle]');
    if (userMenu && userToggle) {
        userToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            userMenu.classList.toggle('open');
        });
        document.addEventListener('click', (event) => {
            if (!userMenu.contains(event.target)) userMenu.classList.remove('open');
        });
    }

    const syncDocsMode = () => {
        if (!document.querySelector('.api-docs-block')) return;
        const hash = location.hash;
        const detail = hash === '#create-order-docs' ? 'redirect-docs' : hash.slice(1);
        let detailMode = false;
        document.querySelectorAll('.api-docs-detail').forEach((panel) => {
            const active = panel.dataset.docs === detail;
            panel.classList.toggle('is-active', active);
            detailMode = detailMode || active;
        });
        const docsMode = hash === '#api-docs' || detailMode;
        document.body.classList.toggle('docs-mode', docsMode);
        document.body.classList.toggle('docs-detail', detailMode);
        const heading = document.querySelector('.page-head h1');
        const sub = document.querySelector('.page-sub');
        if (heading) {
            if (detailMode) {
                heading.textContent = 'API Documentation';
                if (sub) sub.textContent = 'Get started with our API with ease using our user-friendly and detailed API Documentation';
                document.title = 'API Documentation';
            } else if (docsMode) {
                heading.textContent = 'API Documentation';
                if (sub) sub.textContent = 'Different API methods are provided here, and you can use them as per your requirements.';
                document.title = 'API Documentation';
            } else {
                heading.textContent = 'API Credentials';
                if (sub) sub.textContent = 'Generate, manage, and revoke API credentials for secure and seamless integration with our platform';
                document.title = 'API Credentials';
            }
        }
        document.querySelectorAll('.side-nav a').forEach((link) => {
            const href = link.getAttribute('href') || '';
            if (href.includes('/developers')) {
                const isDocs = href.includes('#api-docs');
                link.classList.toggle('active', docsMode ? isDocs : !isDocs);
            }
        });
        if (docsMode) {
            const top = () => window.scrollTo(0, 0);
            requestAnimationFrame(top);
            setTimeout(top, 50);
            setTimeout(top, 200);
        }
    };
    window.addEventListener('hashchange', syncDocsMode);
    syncDocsMode();
    window.addEventListener('load', () => {
        if (document.body.classList.contains('docs-mode')) window.scrollTo(0, 0);
    });
    document.querySelectorAll('[data-docs-jump]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.docsJump)?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        const modal = document.getElementById(btn.dataset.modalOpen);
        if (!modal) return;
        const toggle = (open) => {
            modal.hidden = !open;
            document.body.classList.toggle('modal-open', open);
            if (open) modal.querySelector('select, input:not([type="hidden"])')?.focus();
        };
        btn.addEventListener('click', () => toggle(true));
        modal.querySelectorAll('[data-modal-close]').forEach((el) => el.addEventListener('click', () => toggle(false)));
        modal.addEventListener('click', (event) => { if (event.target === modal) toggle(false); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) toggle(false); });
        if (!modal.hidden) document.body.classList.add('modal-open');
    });
    const connectTerms = document.getElementById('connect-terms');
    if (connectTerms) {
        let pendingForm = null;
        const checks = [...connectTerms.querySelectorAll('[data-connect-check]')];
        const accept = connectTerms.querySelector('[data-connect-accept]');
        const toggle = (open) => {
            connectTerms.hidden = !open;
            document.body.classList.toggle('modal-open', open);
            if (open) accept.focus();
        };
        document.querySelectorAll('[data-connect-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                pendingForm = form;
                toggle(true);
            });
        });
        checks.forEach((box) => box.addEventListener('change', () => box.classList.remove('is-invalid')));
        connectTerms.querySelector('[data-connect-close]').addEventListener('click', () => toggle(false));
        connectTerms.addEventListener('click', (event) => { if (event.target === connectTerms) toggle(false); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !connectTerms.hidden) toggle(false); });
        accept.addEventListener('click', () => {
            const missing = checks.filter((box) => !box.checked);
            if (missing.length) {
                missing.forEach((box) => box.classList.add('is-invalid'));
                missing[0].focus();
                return;
            }
            if (!pendingForm) return;
            toggle(false);
            pendingForm.querySelectorAll('button[type="submit"]').forEach((btn) => { btn.disabled = true; });
            HTMLFormElement.prototype.submit.call(pendingForm);
        });
        window.addEventListener('pageshow', () => {
            document.querySelectorAll('[data-connect-form] button[type="submit"]').forEach((btn) => { btn.disabled = false; });
        });
    }

    const connectedModal = document.getElementById('connected-modal');
    if (connectedModal) {
        const close = () => {
            connectedModal.hidden = true;
            document.body.classList.remove('modal-open');
        };
        document.body.classList.add('modal-open');
        connectedModal.querySelector('[data-connected-close]').addEventListener('click', close);
        connectedModal.addEventListener('click', (event) => { if (event.target === connectedModal) close(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !connectedModal.hidden) close(); });
    }

    document.querySelectorAll('[data-plan-buy]').forEach((form) => {
        const input = form.querySelector('input[name="quantity"]');
        const total = form.querySelector('[data-plan-total]');
        const amount = Number(form.dataset.amount);
        const max = Number(form.dataset.max);
        form.querySelectorAll('[data-qty]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const qty = Math.min(max, Math.max(1, Number(input.value) + Number(btn.dataset.qty)));
                const paise = amount * qty;
                input.value = qty;
                total.textContent = '₹' + (paise / 100).toLocaleString('en-US', { minimumFractionDigits: paise % 100 ? 2 : 0, maximumFractionDigits: 2 });
            });
        });
    });

    const planPay = document.querySelector('[data-plan-pay]');
    if (planPay) {
        document.body.classList.add('modal-open');
        const poll = async () => {
            try {
                const res = await fetch(planPay.dataset.planPay, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const { status } = await res.json();
                    if (status !== 'PENDING') {
                        window.location.href = planPay.dataset.done;
                        return;
                    }
                }
            } catch (e) {}
            setTimeout(poll, 5000);
        };
        setTimeout(poll, 5000);
    }

    const chat = document.querySelector('[data-chat]');
    if (chat) {
        const box = chat.querySelector('.chat-box');
        const fab = chat.querySelector('[data-chat-toggle]');
        const toggleChat = (open) => {
            box.hidden = !open;
            fab.setAttribute('aria-expanded', String(open));
            if (open) box.querySelector('input:not([type="hidden"]), .chat-body a')?.focus();
        };
        fab.addEventListener('click', () => toggleChat(box.hidden));
        chat.querySelector('[data-chat-close]').addEventListener('click', () => { toggleChat(false); fab.focus(); });
        chat.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !box.hidden) { toggleChat(false); fab.focus(); }
        });
    }

    const statusSelect = document.querySelector('#status-modal select[name="status"]');
    if (statusSelect) {
        const utr = document.getElementById('utr');
        const mark = document.querySelector('[data-utr-req]');
        const syncUtr = () => {
            const needed = statusSelect.value === 'SUCCESS';
            utr.required = needed;
            mark.hidden = !needed;
        };
        statusSelect.addEventListener('change', syncUtr);
        syncUtr();
    }

    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.getAttribute('data-copy') || '';
            const original = btn.dataset.label || btn.textContent;
            btn.dataset.label = original;
            const done = (label) => {
                if (btn.hasAttribute('data-copy-icon')) {
                    btn.classList.toggle('is-copied', label === 'Copied');
                    btn.dataset.tip = label;
                    setTimeout(() => { btn.classList.remove('is-copied'); delete btn.dataset.tip; }, 1400);
                    return;
                }
                btn.textContent = label;
                setTimeout(() => { btn.textContent = original; }, 1400);
            };
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(value);
                    done('Copied');
                    return;
                }
            } catch (error) {
                // Fall through to the textarea copy path.
            }
            const field = document.createElement('textarea');
            field.value = value;
            field.setAttribute('readonly', '');
            field.style.position = 'fixed';
            field.style.left = '-9999px';
            document.body.appendChild(field);
            field.select();
            const copied = document.execCommand('copy');
            field.remove();
            done(copied ? 'Copied' : 'Copy failed');
        });
    });
})();
