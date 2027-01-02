document.addEventListener("DOMContentLoaded", () => {
    const card = document.querySelector("#completed-calls");
    const count = document.querySelector("#completed-calls-count");
    const statusText = document.querySelector("#completed-calls-status");
    const apiUrl = card.dataset.api;
    const loginUrl = card.dataset.login;

    async function loadCount() {
        try {
            const response = await fetch(apiUrl, { headers: { "Accept": "application/json" } });
            if (response.status === 403) {
                window.location.href = loginUrl;
                return;
            }

            const data = await response.json();
            if (!response.ok) {
                statusText.textContent = data.error || "Het aantal afgehandelde oproepen kon niet worden opgehaald.";
                return;
            }

            count.textContent = new Intl.NumberFormat("nl-BE").format(data.count);
            statusText.textContent = "Bijgewerkt om " + new Date().toLocaleTimeString("nl-BE");
        } catch (error) {
            statusText.textContent = "Het aantal afgehandelde oproepen is tijdelijk niet beschikbaar.";
        }
    }

    loadCount();
    setInterval(loadCount, 5000);
});
