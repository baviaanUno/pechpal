// P01 · Live lijst met open oproepen voor de pechverhelper.
// Haalt elke 5 seconden api/open_calls.php op (JSON) en bouwt de lijst opnieuw op, zonder de pagina te herladen.
document.addEventListener("DOMContentLoaded", () => {
    const list = document.querySelector("#calls-list");
    const status = document.querySelector("#calls-status");
    const apiUrl = list.dataset.api;
    const loginUrl = list.dataset.login;
    const acceptUrl = list.dataset.accept;
    const detailsUrl = list.dataset.details;
    const csrf = list.dataset.csrf;
    const message = document.querySelector("#calls-message");
    const pollingMessage = document.querySelector("#polling-message");
    const INTERVAL = 5000; // 5 seconden
    let accepting = false; // true zolang een "Aannemen"-verzoek bezig is
    let loading = false;
    let pollTimeout = null;
    let previousCallIds = null;
    const newCallIds = new Set();

    async function loadCalls() {
        // Tabblad niet zichtbaar: niets ophalen, dat spaart de server.
        // Bezig met aannemen: de lijst NIET opnieuw opbouwen, anders zou de knop weer aangaan (dubbele klik).
        if (document.hidden || accepting || loading) {
            return;
        }
        loading = true;
        let redirecting = false;
        try {
            const response = await fetch(apiUrl, { headers: { "Accept": "application/json" } });
            if (response.status === 403) {
                window.location.href = loginUrl; // sessie verlopen of geen pechverhelper
                redirecting = true;
                return;
            }
            if (!response.ok) {
                throw new Error("Status " + response.status);
            }
            const data = await response.json();
            if (!Array.isArray(data.calls)) {
                throw new Error("Ongeldig antwoord van de server");
            }
            const currentCallIds = new Set(data.calls.map((call) => String(call.id)));
            if (previousCallIds !== null) {
                for (const id of currentCallIds) {
                    if (!previousCallIds.has(id)) {
                        newCallIds.add(id);
                    }
                }
            }
            previousCallIds = currentCallIds;

            showCalls(data.calls, newCallIds);
            pollingMessage.hidden = true;
            status.classList.add("live");
            const now = new Date().toLocaleTimeString("nl-BE");
            status.textContent = "● Live · " + data.calls.length + " open · bijgewerkt om " + now;
        } catch (error) {
            pollingMessage.textContent = "Oproepen konden niet worden bijgewerkt. Controleer je verbinding; we proberen opnieuw.";
            pollingMessage.hidden = false;
            status.classList.remove("live");
            status.textContent = "Verbinding verloren, we proberen opnieuw…";
        } finally {
            loading = false;
            if (!redirecting) {
                scheduleNextPoll();
            }
        }
    }

    // Bouwt de kaarten op met createElement + textContent (nooit innerHTML: geen XSS)
    function showCalls(calls, newCallIds) {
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
            const badges = element("div", "call-badges");
            if (newCallIds.has(String(call.id))) {
                badges.append(element("span", "badge badge-new", "Nieuw"));
            }
            badges.append(element("span", "badge badge-open", "Open sinds " + call.time));
            top.append(badges);
            card.append(top);

            card.append(element("h3", "", call.vehicle));
            card.append(element("p", "small", call.description));

            const location = element("div", "between small");
            location.append(element("span", "muted", "Locatie"));
            location.append(element("strong", "", call.address ?? "GPS " + call.latitude + ", " + call.longitude));
            card.append(location);

            const detailsLink = element("a", "btn btn-secondary", "Details");
            detailsLink.href = detailsUrl + "?id=" + encodeURIComponent(call.id);
            card.append(detailsLink);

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
        clearPollTimeout();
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
        refreshCalls();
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

    function clearPollTimeout() {
        if (pollTimeout !== null) {
            window.clearTimeout(pollTimeout);
            pollTimeout = null;
        }
    }

    function scheduleNextPoll() {
        if (document.hidden || accepting) {
            return;
        }
        pollTimeout = window.setTimeout(() => {
            pollTimeout = null;
            loadCalls();
        }, INTERVAL);
    }

    function refreshCalls() {
        clearPollTimeout();
        loadCalls();
    }

    document.addEventListener("visibilitychange", () => {
        if (document.hidden) {
            clearPollTimeout();
        } else {
            refreshCalls();
        }
    });

    refreshCalls(); // meteen ophalen en na afloop opnieuw plannen
});
