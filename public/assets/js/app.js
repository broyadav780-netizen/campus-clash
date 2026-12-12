document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.nav-toggle');
    const menu = document.querySelector('.nav-menu');
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    document.querySelectorAll('[data-live-matches]').forEach((target) => {
        const refresh = async () => {
            try {
                const response = await fetch(target.dataset.liveMatches);
                if (!response.ok) throw new Error('Live match service unavailable');
                const payload = await response.json();
                if (payload.ok) {
                    target.dataset.updated = new Date().toISOString();
                }
            } catch (error) {
                target.dataset.error = error.message;
            }
        };
        refresh();
        window.setInterval(refresh, 15000);
    });
});

