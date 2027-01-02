// K08 · Oproep live volgen: haalt elke 5 seconden de status op en werkt de tijdlijn bij (zonder herladen)
document.addEventListener("DOMContentLoaded", () => {
    const page = document.querySelector("#call-status");
    if (!page) {
        return;
    }

    const apiUrl = page.dataset.api;
    const loginUrl = page.dataset.login;
    const badge = document.querySelector("#call-badge");
    const mechanic = document.querySelector("#call-mechanic");
    const liveText = document.querySelector("#call-live");
    const pollingMessage = document.querySelector("#polling-message");
    const cancelledText = document.querySelector("#call-cancelled");
    const timeline = page.querySelector(".timeline");
    let cancelForm = document.querySelector("#cancel-call-form"); // bestaat enkel zolang de oproep open is
    const steps = [...page.querySelectorAll(".timeline-step")]; // in volgorde: open, aangenomen, onderweg, afgesloten
    const INTERVAL = 5000; // 5 seconden

    let pollTimeout = null;
    let loading = false;
    let finished = page.dataset.open !== "1"; // afgesloten of geannuleerd: niets meer ophalen

    async function loadStatus() {
        // Tabblad niet zichtbaar, al bezig of oproep voorbij: niets ophalen, dat spaart de server
        if (document.hidden || loading || finished) {
            return;
        }
        loading = true;
        let redirecting = false;
        try {
            const response = await fetch(apiUrl, { headers: { "Accept": "application/json" } });
            if (response.status === 403) {
                window.location.href = loginUrl; // sessie verlopen
                redirecting = true;
                return;
            }
            if (!response.ok) {
                throw new Error("Status " + response.status);
            }
            const data = await response.json();
            if (!data.call || typeof data.call.status !== "string") {
                throw new Error("Ongeldig antwoord van de server");
            }
            showStatus(data.call);
            pollingMessage.hidden = true;
        } catch (error) {
            pollingMessage.textContent = "De status kon niet worden bijgewerkt. We proberen opnieuw.";
            pollingMessage.hidden = false;
        } finally {
            loading = false;
            if (!redirecting) {
                scheduleNextPoll();
            }
        }
    }

    // Past de pagina aan met textContent en classList (nooit innerHTML: geen XSS)
    function showStatus(call) {
        badge.textContent = call.status_label;
        badge.className = "badge badge-" + call.status;
        mechanic.textContent = call.mechanic ?? "Nog niet toegewezen";

        // Niet meer open (aangenomen, geannuleerd ...): annuleren kan niet meer, dus de knop weg
        if (cancelForm && call.status !== "open") {
            cancelForm.remove(); // remove() en niet hidden: .stack-sm zet display: flex, en dat wint van hidden
            cancelForm = null;
        }

        if (call.status === "geannuleerd") {
            timeline.hidden = true;
            cancelledText.hidden = false;
        } else {
            const currentIndex = steps.findIndex((step) => step.dataset.step === call.status);
            steps.forEach((step, index) => {
                const isDone = index < currentIndex || (index === currentIndex && call.status === "afgesloten");
                step.classList.toggle("done", isDone);
                step.classList.toggle("current", index === currentIndex && !isDone);
            });
            setStepTime("aangenomen", call.time_accepted);
            setStepTime("afgesloten", call.time_closed);
        }

        if (!call.is_open) {
            finished = true; // afgesloten of geannuleerd: stoppen met ophalen
            liveText.hidden = true;
        }
    }

    function setStepTime(status, time) {
        const step = steps.find((s) => s.dataset.step === status);
        const timeElement = step?.querySelector("[data-time]");
        if (timeElement && time) {
            timeElement.textContent = time;
        }
    }

    function scheduleNextPoll() {
        if (document.hidden || finished) {
            return;
        }
        pollTimeout = window.setTimeout(() => {
            pollTimeout = null;
            loadStatus();
        }, INTERVAL);
    }

    function clearPollTimeout() {
        if (pollTimeout !== null) {
            window.clearTimeout(pollTimeout);
            pollTimeout = null;
        }
    }

    // Tabblad verborgen: wachten. Terug zichtbaar: meteen bijwerken.
    document.addEventListener("visibilitychange", () => {
        clearPollTimeout();
        if (!document.hidden) {
            loadStatus();
        }
    });

    scheduleNextPoll(); // de eerste status staat al op de pagina (PHP), dus pas binnen 5 seconden ophalen
});
