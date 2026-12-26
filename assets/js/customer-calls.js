document.addEventListener("DOMContentLoaded", () => {
    const customerBlock = document.querySelector("[data-customer-calls-url]");
    if (!customerBlock) {
        return;
    }

    const apiUrl = customerBlock.dataset.customerCallsUrl;
    const cardsById = new Map(
        [...customerBlock.querySelectorAll("[data-customer-id]")]
            .map(card => [card.dataset.customerId, card])
    );

    async function updateCustomerCalls() {
        // Tabblad niet zichtbaar: niets ophalen, dat spaart de server (zoals in open-oproepen.js)
        if (document.hidden) {
            return;
        }
        try {
            const response = await fetch(apiUrl, { headers: { "Accept": "application/json" } });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.error || "Oproepen per klant konden niet worden opgehaald.");
            }

            if (!Array.isArray(data.customers)) {
                throw new Error("De server gaf geen geldige klantenlijst terug.");
            }

            for (const customer of data.customers) {
                const card = cardsById.get(String(customer.id));
                const callCount = card?.querySelector("[data-call-count]");
                if (callCount) {
                    callCount.textContent = String(customer.call_count);
                }
            }
        } catch (error) {
            console.error("Oproepen per klant konden niet worden bijgewerkt.", error);
        }
    }

    updateCustomerCalls();
    setInterval(updateCustomerCalls, 5000);

    // Terug naar dit tabblad: meteen bijwerken in plaats van tot 5 seconden te wachten
    document.addEventListener("visibilitychange", () => {
        if (!document.hidden) {
            updateCustomerCalls();
        }
    });
});
