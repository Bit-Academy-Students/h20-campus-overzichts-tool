import { changeNavbarTitle } from "./changeTitle";

changeNavbarTitle("Contactpersoon Maken");

const form = document.getElementById("personForm");
const submitButton = document.getElementById("submitPerson");
const message = document.getElementById("formMessage");
const selectedCompanyText = document.getElementById("selectedCompany");
const companyList = document.getElementById("companyPickList");
const companySearch = document.getElementById("companySearch");
const typeButton = document.getElementById("companyType");

const typeLabels = { client: "Client", contractor: "Contractor" };
const companies = { client: [], contractor: [] };
let companyType = "client";
let selectedCompany = null; // { type, id, name }

typeButton.addEventListener("click", () => {
    companyType = companyType === "client" ? "contractor" : "client";
    typeButton.textContent = companyType === "client" ? "Clients" : "Contractors";
    renderCompanies();
});

companySearch.addEventListener("input", renderCompanies);

loadCompanies();

function showMessage(text, isError = false) {
    message.textContent = text;
    message.classList.toggle("is-error", isError);
}

function emptyText(text) {
    const p = document.createElement("p");
    p.className = "emptyText";
    p.textContent = text;
    return p;
}

async function loadCompanies() {
    try {
        const [clients, contractors] = await Promise.all(
            ["/api/clients", "/api/contractors"].map(async (url) => {
                const response = await fetch(url, { headers: { Accept: "application/json" } });
                if (!response.ok) throw new Error("Bedrijven konden niet worden geladen.");
                return response.json();
            })
        );
        companies.client = clients;
        companies.contractor = contractors;
        renderCompanies();
    } catch (error) {
        companyList.replaceChildren(emptyText(error.message));
    }
}

function renderCompanies() {
    const search = companySearch.value.trim().toLowerCase();
    const filtered = companies[companyType].filter((company) =>
        `${company.name ?? ""} ${company.city ?? ""}`.toLowerCase().includes(search)
    );

    companyList.replaceChildren();

    if (!filtered.length) {
        companyList.append(emptyText(companies[companyType].length ? "Geen bedrijven gevonden." : `Er zijn nog geen ${typeLabels[companyType].toLowerCase()}s.`));
        return;
    }

    filtered.forEach((company) => {
        const isSelected = selectedCompany?.type === companyType && Number(selectedCompany.id) === Number(company.id);
        const card = document.createElement("button");
        const name = document.createElement("span");
        const sub = document.createElement("span");

        card.type = "button";
        card.className = "companyCard";
        card.classList.toggle("selected", isSelected);
        card.setAttribute("aria-pressed", String(isSelected));
        name.className = "cardTitle";
        name.textContent = company.name;
        sub.className = "cardSub";
        sub.textContent = [typeLabels[companyType], company.city].filter(Boolean).join(" - ");

        card.addEventListener("click", () => {
            selectedCompany = { type: companyType, id: company.id, name: company.name };
            updateSelectedCompany();
            renderCompanies();
        });

        card.append(name, sub);
        companyList.append(card);
    });
}

function updateSelectedCompany() {
    if (selectedCompany) {
        selectedCompanyText.textContent = `${typeLabels[selectedCompany.type]}: ${selectedCompany.name}`;
    } else {
        selectedCompanyText.textContent = "Nog geen bedrijf gekozen. Kies rechts een client of contractor.";
    }
    selectedCompanyText.classList.toggle("is-chosen", Boolean(selectedCompany));
}

form.addEventListener("submit", async (event) => {
    event.preventDefault();
    showMessage("");

    if (!selectedCompany) {
        showMessage("Kies rechts een client of contractor om de contactpersoon aan te koppelen.", true);
        return;
    }

    const value = (name) => form.elements[name].value.trim() || null;

    submitButton.disabled = true;
    submitButton.textContent = "Bezig met aanmaken...";

    try {
        const response = await fetch("/api/contact-persons", {
            method: "POST",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                first_name: value("first_name"),
                last_name: value("last_name"),
                job_title: value("job_title"),
                email: value("email"),
                phone: value("phone"),
                [`${selectedCompany.type}_id`]: selectedCompany.id,
            }),
        });
        const result = await response.json().catch(() => ({}));

        if (!response.ok) {
            const errors = Object.values(result.errors ?? {}).flat();
            throw new Error(errors[0] ?? result.message ?? "De contactpersoon kon niet worden aangemaakt.");
        }

        form.reset();
        selectedCompany = null;
        updateSelectedCompany();
        renderCompanies();
        showMessage(`${result.first_name} ${result.last_name} is aangemaakt.`);
    } catch (error) {
        showMessage(error.message, true);
    } finally {
        submitButton.disabled = false;
        submitButton.textContent = "Contactpersoon aanmaken";
    }
});
