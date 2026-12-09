// P01 · Live lijst met open oproepen voor de pechverhelper.
// Haalt elke 5 seconden api/open_calls.php op (JSON) en bouwt de lijst opnieuw op, zonder de pagina te herladen.
document.addEventListener("DOMContentLoaded", () => {
    const list = document.querySelector("#calls-list");
    const status = document.querySelector("#calls-status");
    const apiUrl = list.dataset.api;
    const loginUrl = list.dataset.login;
    const acceptUrl = list.dataset.accept;
    const csrf = list.dataset.csrf;
    const message = document.querySelector("#calls-message");
    const INTERVAL = 5000; // 5 seconden
    let accepting = false; // true zolang een "Aannemen"-verzoek bezig is

    async function loadCalls() {
        // Tabblad niet zichtbaar: niets ophalen, dat spaart de server.
        // Bezig met aannemen: de lijst NIET opnieuw opbouwen, anders zou de knop weer aangaan (dubbele klik).
        if (document.hidden || accepting) {
            return;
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

            const button = element("button", "btn btn-primary", "Aannemen");
            button.type = "button";
            button.addEventListener("click", () => acceptCall(call.id));
            card.append(button);

            list.append(card);
        }
    }

    // Knop "Aannemen": stuurt het id naar api/accept_call.php (met het CSRF-token) en volgt het antwoord
    async function acceptCall(callId) {
        if (accepting) {
            return;
        }
        accepting = true;
        message.hidden = true;
        const buttons = list.querySelectorAll("button");
        buttons.forEach((b) => { b.disabled = true; });  // geen dubbele klikken
        status.textContent = "Bezig met aannemen…";

        try {
            const response = await fetch(acceptUrl, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/x-www-form-urlencoded",
                    "X-CSRF": csrf,
                },
                body: new URLSearchParams({ call_id: callId }),
            });
            if (response.status === 403) {
                window.location.href = loginUrl; // sessie verlopen
                return;
            }

            let data = null;
            try { data = await response.json(); } catch (error) { /* geen JSON, bv. bij een ongeldig token (419) */ }

            if (response.ok && data && data.ok) {
                window.location.href = data.redirect; // naar de details; de knoppen blijven uit
                return;
            }
            showMessage(data && data.message ? data.message : "Er ging iets mis. Herlaad de pagina en probeer opnieuw.");
        } catch (error) {
            showMessage("Geen verbinding. Probeer het opnieuw.");
        }

        // Enkel bij een fout komen we hier: de lijst meteen vernieuwen (de oproep die weg is, verdwijnt) en de knoppen werken weer
        accepting = false;
        loadCalls();
    }

    function showMessage(text) {
        message.textContent = text;
        message.hidden = false;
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
