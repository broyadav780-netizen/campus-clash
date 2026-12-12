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
        const formatSchedule = (value) => {
            if (!value) return 'Schedule to be announced';
            const date = new Date(`${String(value).replace(' ', 'T')}+05:30`);
            return Number.isNaN(date.getTime())
                ? 'Schedule to be announced'
                : new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
        };

        const render = (matches) => {
            const fragment = document.createDocumentFragment();
            matches.forEach((match) => {
                const row = document.createElement('article');
                row.className = 'match-row';
                row.dataset.matchId = String(match.id);

                const status = document.createElement('div');
                status.className = `match-status${match.status === 'live' ? ' live' : ''}`;
                status.textContent = String(match.status || 'scheduled').toUpperCase();

                const teamOne = document.createElement('div');
                teamOne.className = 'match-team';
                teamOne.textContent = String(match.team_one || 'Team TBA');

                const score = document.createElement('div');
                score.className = 'match-vs';
                const hasVerifiedScore = match.team_one_score !== null && match.team_two_score !== null;
                score.textContent = hasVerifiedScore
                    ? `${match.team_one_score} : ${match.team_two_score}`
                    : 'VS';

                const teamTwo = document.createElement('div');
                teamTwo.className = 'match-team';
                teamTwo.textContent = String(match.team_two || 'Team TBA');

                const meta = document.createElement('div');
                meta.className = 'match-time';
                const tournament = document.createElement('strong');
                tournament.textContent = String(match.tournament_name || 'Tournament');
                meta.append(tournament, document.createElement('br'), document.createTextNode(formatSchedule(match.scheduled_at)));
                if (match.status === 'completed' && !hasVerifiedScore) {
                    const note = document.createElement('span');
                    note.textContent = 'Result awaiting official verification';
                    meta.append(document.createElement('br'), note);
                }

                row.append(status, teamOne, score, teamTwo, meta);
                fragment.append(row);
            });
            if (matches.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'empty-state';
                const icon = document.createElement('i');
                icon.className = 'bi bi-clock-history';
                icon.setAttribute('aria-hidden', 'true');
                const heading = document.createElement('h2');
                heading.textContent = 'No published matches';
                const message = document.createElement('p');
                message.textContent = 'Verified tournament schedules will appear here when organizers publish them.';
                empty.append(icon, heading, message);
                fragment.append(empty);
            }
            target.replaceChildren(fragment);
        };

        const refresh = async () => {
            target.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(target.dataset.liveMatches, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Match centre is temporarily unavailable.');
                const payload = await response.json();
                if (!payload.ok || !Array.isArray(payload.data)) throw new Error('Match centre is temporarily unavailable.');
                render(payload.data);
                target.dataset.updated = new Date().toISOString();
                delete target.dataset.error;
            } catch (error) {
                target.dataset.error = error.message;
            } finally {
                target.setAttribute('aria-busy', 'false');
            }
        };
        refresh();
        window.setInterval(refresh, 15000);
    });
});
