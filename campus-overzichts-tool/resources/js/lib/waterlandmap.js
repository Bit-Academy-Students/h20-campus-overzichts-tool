import { changeNavbarTitle } from "./changeTitle.js";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

changeNavbarTitle("Partner Map");

const map = L.map("map").setView([52.519084, 4.973111], 12);
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    maxZoom: 19,
}).addTo(map);

const contractorMarkers = new Map();
const redPin = L.divIcon({
    className: "contractor-pin-icon",
    html: '<svg viewBox="0 0 25 41" aria-hidden="true"><path fill="#e53362" stroke="#fff" stroke-width="2" d="M12.5 1C6.1 1 1 6.1 1 12.5c0 8.6 11.5 27 11.5 27S24 21.1 24 12.5C24 6.1 18.9 1 12.5 1Z"/><circle cx="12.5" cy="12.5" r="4" fill="#fff"/></svg>',
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [0, -38],
});

const showAllButton = document.getElementById("showAllContractors");
showAllButton.hidden = true;
showAllButton.addEventListener("click", showAllContractors);
loadLocations();

async function loadLocations() {
    const list = document.getElementById("list");
    list.replaceChildren(showAllButton);

    try {
        const response = await fetch("/api/contractors", {
            headers: { Accept: "application/json" },
        });
        if (!response.ok) throw new Error("De opdrachtnemers konden niet worden geladen.");

        const contractors = await response.json();
        if (!contractors.length) {
            renderContractorListMessage("Nog geen bedrijven", "Opdrachtnemers verschijnen hier zodra ze zijn toegevoegd.");
            return;
        }

        const locatedContractors = contractors
            .map((contractor) => ({ ...contractor, mapCoordinates: getCoordinatesFromAddress(contractor.address) }))
            .filter((contractor) => contractor.mapCoordinates !== null);

        if (!locatedContractors.length) {
            renderContractorListMessage("Geen kaartlocaties", "De opgeslagen opdrachtnemers hebben nog geen coördinaten.");
            return;
        }

        locatedContractors.forEach((contractor) => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "contractor-map-item";

            const name = document.createElement("strong");
            name.textContent = contractor.name;
            const location = document.createElement("span");
            location.textContent = [getDisplayAddress(contractor.address), contractor.city].filter(Boolean).join(", ");
            button.append(name, location);
            const marker = L.marker(
                [contractor.mapCoordinates.latitude, contractor.mapCoordinates.longitude],
                { icon: redPin },
            ).addTo(map);
            const popupContent = document.createElement("div");
            popupContent.className = "contractor-pin-popup";
            const popupName = document.createElement("strong");
            popupName.textContent = contractor.name;
            popupContent.append(popupName);

            const websiteUrl = getSafeWebsiteUrl(contractor.website);
            if (websiteUrl) {
                const websiteLink = document.createElement("a");
                websiteLink.href = websiteUrl.href;
                websiteLink.textContent = "Bezoek website";
                websiteLink.target = "_blank";
                websiteLink.rel = "noopener noreferrer";
                popupContent.append(websiteLink);
            }
            marker.bindPopup(popupContent);
            contractorMarkers.set(String(contractor.id), marker);
            button.addEventListener("click", () => {
                document.querySelectorAll(".contractor-map-item.is-selected").forEach((item) => item.classList.remove("is-selected"));
                button.classList.add("is-selected");
                map.setView([contractor.mapCoordinates.latitude, contractor.mapCoordinates.longitude], 15);
                marker.openPopup();
            });
            list.append(button);
        });
        showAllButton.hidden = false;
        showAllContractors();
    } catch (error) {
        renderContractorListMessage("Lijst niet beschikbaar", error.message, true);
    }
}

function getSafeWebsiteUrl(website) {
    if (typeof website !== "string" || !website.trim()) return null;

    try {
        const value = website.trim();
        const url = new URL(/^[a-z][a-z\d+.-]*:/i.test(value) ? value : `https://${value}`);
        return ["http:", "https:"].includes(url.protocol) ? url : null;
    } catch {
        return null;
    }
}

function showAllContractors() {
    document.querySelectorAll(".contractor-map-item.is-selected").forEach((item) => item.classList.remove("is-selected"));
    const markers = [...contractorMarkers.values()];
    if (!markers.length) return;
    const bounds = L.featureGroup(markers).getBounds();
    map.fitBounds(bounds, { padding: [32, 32], maxZoom: 13 });
}

function renderContractorListMessage(titleText, detailText, isError = false) {
    const message = document.createElement("div");
    message.className = `contractor-list-message${isError ? " is-error" : ""}`;
    message.setAttribute("role", isError ? "alert" : "status");

    const icon = document.createElement("span");
    icon.className = "contractor-list-message-icon";
    icon.setAttribute("aria-hidden", "true");
    icon.textContent = isError ? "!" : "⌖";

    const title = document.createElement("strong");
    title.textContent = titleText;
    const detail = document.createElement("p");
    detail.textContent = detailText;
    message.append(icon, title, detail);
    document.getElementById("list").append(message);
}

function getCoordinatesFromAddress(address = "") {
    if (typeof address !== "string") return null;

    const match = address.match(/\[lat=(-?\d+(?:\.\d+)?);\s*lon=(-?\d+(?:\.\d+)?)\]\s*$/);
    if (!match) return null;

    const latitude = Number(match[1]);
    const longitude = Number(match[2]);
    if (latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) return null;

    return { latitude, longitude };
}

function getDisplayAddress(address = "") {
    if (typeof address !== "string") return "";

    return address.replace(/\s*\[lat=-?\d+(?:\.\d+)?;\s*lon=-?\d+(?:\.\d+)?\]\s*$/, "");
}
