// Knop "Gebruik mijn locatie" op K06:
// 1. vraagt de GPS-locatie aan de browser en zet ze in de verborgen velden latitude en longitude
// 2. zoekt het straatadres op bij OpenStreetMap (Nominatim) en zet het in het adresveld,
//    zodat de klant het kan controleren en aanpassen
document.addEventListener("DOMContentLoaded", () => {
    const button = document.querySelector("#use-location");
    const statusText = document.querySelector("#location-status");
    const latitude = document.querySelector("input[name=latitude]");
    const longitude = document.querySelector("input[name=longitude]");
    const address = document.querySelector("input[name=address]");

    if (!button) {
        return; // geen formulier op deze pagina (bv. geen voertuig met lidmaatschap)
    }

    // Oude browser zonder GPS? Knop verbergen, de klant typt gewoon een adres.
    if (!("geolocation" in navigator)) {
        button.hidden = true;
        return;
    }

    button.addEventListener("click", () => {
        statusText.textContent = "Locatie zoeken…";

        navigator.geolocation.getCurrentPosition(
            (position) => {
                // tot 6 cijfers na de komma, zoals in de database
                latitude.value = position.coords.latitude.toFixed(6);
                longitude.value = position.coords.longitude.toFixed(6);
                findAddress(latitude.value, longitude.value);
            },
            () => {
                // geweigerd of niet gevonden: velden leeg maken, adres typen
                latitude.value = "";
                longitude.value = "";
                statusText.textContent = "Locatie niet beschikbaar. Typ hieronder een adres.";
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    // Coördinaten -> leesbaar adres ("reverse geocoding") via OpenStreetMap
    async function findAddress(lat, lng) {
        statusText.textContent = "Adres opzoeken…";
        try {
            const url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=nl"
                + "&lat=" + encodeURIComponent(lat) + "&lon=" + encodeURIComponent(lng);
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error("Nominatim gaf status " + response.status);
            }
            const data = await response.json();
            address.value = formatAddress(data);
            statusText.textContent = "Locatie gevonden. Klopt het adres niet helemaal? Pas het gerust aan.";
        } catch (error) {
            // geen internet of dienst niet bereikbaar: de GPS-coördinaten worden toch meegestuurd
            statusText.textContent = "Locatie gevonden, maar het adres niet. Typ het adres zelf (mag ook leeg blijven).";
        }
    }

    // Maakt "Straat 12, 9000 Gent" van het antwoord van Nominatim
    function formatAddress(data) {
        const addressParts = data.address || {};
        const street = [addressParts.road, addressParts.house_number].filter(Boolean).join(" ");
        const city = [addressParts.postcode, addressParts.city || addressParts.town || addressParts.village || addressParts.municipality].filter(Boolean).join(" ");
        const shortAddress = [street, city].filter(Boolean).join(", ");
        return (shortAddress || data.display_name || "").slice(0, 255); // max. 255 tekens, zoals in de database
    }
});
