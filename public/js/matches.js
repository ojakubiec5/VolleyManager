document.addEventListener('DOMContentLoaded', () => {
    const livePanel = document.getElementById('live-panel');
    const liveTitle = document.getElementById('live-title');
    const liveScoreboard = document.getElementById('live-scoreboard');
    const liveStatus = document.getElementById('live-status');
    const eventLog = document.getElementById('event-log');

    if (!livePanel) return;

    const renderEvents = (title, scoreText, events) => {
        livePanel.hidden = false;
        liveTitle.textContent = title;
        liveScoreboard.textContent = scoreText;
        eventLog.innerHTML = '';

        events.slice().reverse().forEach((ev) => {
            const li = document.createElement('li');
            li.textContent = `[Set ${ev.set}] ${ev.description}`;
            eventLog.appendChild(li);
        });
    };

    document.querySelectorAll('.btn-simulate').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const matchId = btn.dataset.matchId;
            btn.disabled = true;
            btn.textContent = 'Symulacja...';
            livePanel.hidden = false;
            liveStatus.textContent = 'Łączenie z silnikiem meczu...';

            try {
                const response = await fetch(`/api/matches/${matchId}/simulate`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                if (!response.ok) {
                    liveStatus.textContent = `Błąd: ${data.error || 'Nie udało się rozegrać meczu.'}`;
                    btn.disabled = false;
                    btn.textContent = 'Rozegraj mecz';
                    return;
                }

                const scoreCell = document.getElementById(`score-${matchId}`);
                if (scoreCell) {
                    scoreCell.innerHTML = `<span class="badge-points">${data.home_sets} : ${data.away_sets}</span>`;
                }

                liveStatus.textContent = 'Mecz zakończony! Wynik zapisany w bazie PostgreSQL.';
                renderEvents(
                    `${data.home_club} vs ${data.away_club}`,
                    `${data.home_sets} : ${data.away_sets}`,
                    data.events
                );

                btn.textContent = 'Zakończono';
            } catch (err) {
                liveStatus.textContent = 'Błąd połączenia z serwerem.';
                btn.disabled = false;
                btn.textContent = 'Rozegraj mecz';
            }
        });
    });

    document.querySelectorAll('.btn-show-log').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const matchId = btn.dataset.matchId;
            livePanel.hidden = false;
            liveStatus.textContent = 'Pobieranie przebiegu meczu...';

            try {
                const response = await fetch(`/api/matches/${matchId}`, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                if (!response.ok) {
                    liveStatus.textContent = `Błąd: ${data.error || 'Brak danych.'}`;
                    return;
                }

                liveStatus.textContent = 'Archiwalny przebieg spotkania';
                renderEvents(
                    `${data.match.home_club_name} vs ${data.match.away_club_name}`,
                    `${data.match.home_sets} : ${data.match.away_sets}`,
                    data.events
                );
            } catch (err) {
                liveStatus.textContent = 'Błąd pobierania danych.';
            }
        });
    });
});
