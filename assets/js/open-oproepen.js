// P01 · Live lijst met open oproepen voor de pechverhelper.
// Haalt elke 5 seconden api/open_calls.php op (JSON) en bouwt de lijst opnieuw op, zonder de pagina te herladen.
document.addEventListener("DOMContentLoaded", () => {
    const list = document.querySelector("#calls-list");
    const status = document.querySelector("#calls-status");
    const apiUrl = list.dataset.api;
    const loginUrl = list.dataset.login;
    const INTERVAL = 5000; // 5 seconden

    async function loadCalls() {
        if (document.hidden) {
            return; // tabblad niet zichtbaar: niets ophalen, dat spaart de server
        }
        try {
            const response = await fetch(apiUrl, { headers: { "Accept": "application/json" } });
            if (response.status === 403) {
                window.location.href = loginUrl; // sessie verlopen of geen pechverhelper
                return;
            }
            if (!response.ok) {
                throw new Error("Status " + response.status);
            }
            const data = await response.json();
            showCalls(data.calls);
            const now = new Date().toLocaleTimeString("nl-BE");
            status.textContent = "● Live · " + data.calls.length + " open · bijgewerkt om " + now;
        } catch (error) {
            status.textContent = "Verbinding verloren, we proberen opnieuw…";
        }
    }

    // Bouwt de kaarten op met createElement + textContent (nooit innerHTML: geen XSS)
    function showCalls(calls) {
        list.replaceChildren();

        if (calls.length === 0) {
            const empty = element("div", "card center");
            empty.append(element("p", "small muted", "Geen open oproepen. Nieuwe pech verschijnt hier vanzelf."));
            list.append(empty);
            return;
        }

        for (const call of calls) {
            const card = element("article", "card stack-sm");

            const top = element("div", "between");
            top.append(element("span", "plate", call.license_plate));
            top.append(element("span", "badge badge-open", "Open sinds " + call.time));
            card.append(top);

            card.append(element("h3", "", call.vehicle));
            card.append(element("p", "small", call.description));

            const location = element("div", "between small");
            location.append(element("span", "muted", "Locatie"));
            location.append(element("strong", "", call.address ?? "GPS " + call.latitude + ", " + call.longitude));
            card.append(location);

            // de knop "Aannemen" komt in het volgende issue
            list.append(card);
        }
    }

    // Klein hulpje: element met klasse en (veilige) tekst
    function element(tag, className, text = "") {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text) el.textContent = text;
        return el;
    }

    loadCalls();                         // meteen bij het openen
    setInterval(loadCalls, INTERVAL);    // en daarna elke 5 seconden
});
