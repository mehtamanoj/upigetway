(function () {
    const shell = document.getElementById('panelShell');
    if (!shell) return;

    const open = () => shell.classList.add('side-open');
    const close = () => shell.classList.remove('side-open');

    document.querySelectorAll('[data-toggle-side]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 900px)').matches) {
                shell.classList.toggle('side-open');
                return;
            }
            shell.classList.toggle('side-collapsed');
        });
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

    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const value = btn.getAttribute('data-copy') || '';
            const original = btn.dataset.label || btn.textContent;
            btn.dataset.label = original;
            const done = (label) => {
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
