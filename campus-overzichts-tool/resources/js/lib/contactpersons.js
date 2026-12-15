import { changeNavbarTitle } from "./changeTitle";

changeNavbarTitle("Contactpersonen");

const personList = document.getElementById("personList");
const personSearch = document.getElementById("personSearch");
const detailContent = document.getElementById("detailContent");
const assignmentList = document.getElementById("assignmentList");
const assignmentSearch = document.getElementById("assignmentSearch");
const message = document.getElementById("personMessage");

let persons = [];
let assignments = [];
const companyNames = { client: new Map(), contractor: new Map() };
let selectedId = null;

personSearch.addEventListener("input", renderPersons);
assignmentSearch.addEventListener("input", renderAssignments);

loadData();

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').content;
}

async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: "application/json" } });
    if (!response.ok) throw new Error("Gegevens konden niet worden geladen.");
    return response.json();
}

async function sendJson(url, method, body) {
    const headers = { Accept: "application/json", "X-CSRF-TOKEN": csrfToken() };
    if (body) headers["Content-Type"] = "application/json";

    const response = await fetch(url, {
        method,
        headers,
        body: body ? JSON.stringify(body) : undefined,
    });

    if (!response.ok) {
        const result = await response.json().catch(() => ({}));
        const errors = Object.values(result.errors ?? {}).flat();
        throw new Error(errors[0] ?? result.message ?? "Er ging iets mis.");
    }
}

function showMessage(text, isError = false) {
    message.textContent = text;
    message.classList.toggle("is-error", isError);
}

function fullName(person) {
    return `${person.first_name} ${person.last_name}`;
}

function findPerson(id) {
    return persons.find((person) => Number(person.id) === Number(id));
}

function companyLabel(person) {
    if (person.client_id) {
        return `Client: ${companyNames.client.get(Number(person.client_id)) ?? "onbekend"}`;
    }
    if (person.contractor_id) {
        return `Contractor: ${companyNames.contractor.get(Number(person.contractor_id)) ?? "onbekend"}`;
    }
    return "Geen bedrijf";
}

async function loadAllAssignments() {
    const result = [];
    let page = 1;
    let lastPage = 1;

    do {
        const data = await getJson(`/api/assignments?per_page=100&page=${page}`);
        result.push(...(data.data ?? []));
        lastPage = data.last_page ?? 1;
        page += 1;
    } while (page <= lastPage);

    return result;
}

async function loadData() {
    try {
        const [personData, clients, contractors, assignmentData] = await Promise.all([
            getJson("/api/contact-persons"),
            getJson("/api/clients"),
            getJson("/api/contractors"),
            loadAllAssignments(),
        ]);

        persons = personData;
        assignments = assignmentData;
        clients.forEach((client) => companyNames.client.set(Number(client.id), client.name));
        contractors.forEach((contractor) => companyNames.contractor.set(Number(contractor.id), contractor.name));
    } catch (error) {
        personList.replaceChildren(emptyText(error.message));
        assignmentList.replaceChildren(emptyText(error.message));
        return;
    }

    renderAll();
}

function renderAll() {
    renderPersons();
    renderDetail();
    renderAssignments();
}

function emptyText(text) {
    const p = document.createElement("p");
    p.className = "emptyText";
    p.textContent = text;
    return p;
}

function selectPerson(id) {
    selectedId = id;
    showMessage("");
    renderAll();
}

// Maakt van een element een plek waar je een artikel op kunt laten vallen.
function addDropTarget(element, personId) {
    element.addEventListener("dragover", (event) => {
        if (!event.dataTransfer.types.includes("text/plain")) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = "link";
        element.classList.add("drop-hover");
    });
    element.addEventListener("dragleave", (event) => {
        if (!element.contains(event.relatedTarget)) element.classList.remove("drop-hover");
    });
    element.addEventListener("drop", (event) => {
        event.preventDefault();
        element.classList.remove("drop-hover");
        const assignmentId = Number(event.dataTransfer.getData("text/plain"));
        if (assignmentId) linkAssignment(assignmentId, personId);
    });
}

function renderPersons() {
    const search = personSearch.value.trim().toLowerCase();
    const filtered = persons.filter((person) =>
        `${fullName(person)} ${companyLabel(person)}`.toLowerCase().includes(search)
    );

    personList.replaceChildren();

    if (!filtered.length) {
        personList.append(emptyText(persons.length ? "Geen contactpersonen gevonden." : "Er zijn nog geen contactpersonen."));
        return;
    }

    filtered.forEach((person) => {
        const card = document.createElement("button");
        const name = document.createElement("span");
        const company = document.createElement("span");

        card.type = "button";
        card.className = "personCard";
        card.classList.toggle("selected", Number(person.id) === Number(selectedId));
        card.setAttribute("aria-pressed", String(Number(person.id) === Number(selectedId)));
        name.className = "cardTitle";
        name.textContent = fullName(person);
        company.className = "cardSub";
        company.textContent = companyLabel(person);

        card.addEventListener("click", () => selectPerson(person.id));
        addDropTarget(card, person.id);

        card.append(name, company);
        personList.append(card);
    });
}

function renderDetail() {
    const person = findPerson(selectedId);
    detailContent.replaceChildren();

    if (!person) {
        const empty = document.createElement("p");
        empty.className = "emptyState";
        empty.textContent = "Kies links een contactpersoon om de details te zien.";
        detailContent.append(empty);
        return;
    }

    // Kop met naam en functie
    const header = document.createElement("div");
    const name = document.createElement("h2");
    const jobTitle = document.createElement("p");
    header.className = "detailHeader";
    name.textContent = fullName(person);
    jobTitle.textContent = person.job_title || "Geen functie opgegeven";
    header.append(name, jobTitle);

    // Gegevens
    const info = document.createElement("dl");
    info.className = "detailInfo";
    addInfoRow(info, "Bedrijf", companyLabel(person));
    addInfoRow(info, "E-mail", person.email, person.email ? `mailto:${person.email}` : null);
    addInfoRow(info, "Telefoon", person.phone, person.phone ? `tel:${person.phone}` : null);

    // Gekoppelde artikelen + sleepvak
    const section = document.createElement("section");
    const sectionTitle = document.createElement("h3");
    const dropZone = document.createElement("div");
    const linkedList = document.createElement("div");
    section.className = "detailSection";
    sectionTitle.textContent = "Gekoppelde artikelen";
    dropZone.id = "dropZone";
    dropZone.textContent = "Sleep een artikel van rechts hierheen om het te koppelen";
    linkedList.className = "linkedList";
    addDropTarget(dropZone, person.id);

    const linked = assignments.filter((assignment) => Number(assignment.contact_person_id) === Number(person.id));
    if (!linked.length) {
        const none = document.createElement("p");
        none.className = "emptyText";
        none.textContent = "Nog geen artikelen gekoppeld.";
        linkedList.append(none);
    }

    linked.forEach((assignment) => {
        const card = document.createElement("div");
        const title = document.createElement("p");
        const unlink = document.createElement("button");

        card.className = "linkedCard";
        title.textContent = assignment.title ?? "Artikel zonder titel";
        unlink.type = "button";
        unlink.className = "denyButton";
        unlink.textContent = "Ontkoppel";
        unlink.addEventListener("click", () => unlinkAssignment(assignment.id));

        card.append(title, unlink);
        linkedList.append(card);
    });

    section.append(sectionTitle, dropZone, linkedList);

    // Verwijderen
    const actions = document.createElement("div");
    const remove = document.createElement("button");
    actions.className = "detailActions";
    remove.type = "button";
    remove.className = "denyButton";
    remove.textContent = "Verwijder contactpersoon";
    remove.addEventListener("click", () => deletePerson(person));
    actions.append(remove);

    detailContent.append(header, info, section, actions);
}

function addInfoRow(list, label, value, href = null) {
    const term = document.createElement("dt");
    const description = document.createElement("dd");
    term.textContent = label;

    if (value && href) {
        const link = document.createElement("a");
        link.href = href;
        link.textContent = value;
        description.append(link);
    } else {
        description.textContent = value || "Niet opgegeven";
    }

    list.append(term, description);
}

function renderAssignments() {
    const search = assignmentSearch.value.trim().toLowerCase();
    const filtered = assignments.filter((assignment) =>
        (assignment.title ?? "").toLowerCase().includes(search)
    );

    assignmentList.replaceChildren();

    if (!filtered.length) {
        assignmentList.append(emptyText(assignments.length ? "Geen artikelen gevonden." : "Er zijn nog geen artikelen."));
        return;
    }

    filtered.forEach((assignment) => {
        const card = document.createElement("div");
        const title = document.createElement("span");
        const linkedTo = document.createElement("span");
        const linkButton = document.createElement("button");
        const owner = findPerson(assignment.contact_person_id);
        const isLinkedToSelected = selectedId !== null && Number(assignment.contact_person_id) === Number(selectedId);

        card.className = "assignmentCard";
        card.draggable = true;
        title.className = "cardTitle";
        title.textContent = assignment.title ?? "Artikel zonder titel";
        linkedTo.className = "cardSub";
        linkedTo.textContent = owner ? `Contactpersoon: ${fullName(owner)}` : "Geen contactpersoon";

        // Knop als alternatief voor slepen (bijv. met toetsenbord)
        linkButton.type = "button";
        linkButton.className = "pinkButton smallButton";
        linkButton.textContent = isLinkedToSelected ? "Gekoppeld" : "Koppel aan geselecteerde";
        linkButton.disabled = selectedId === null || isLinkedToSelected;
        linkButton.addEventListener("click", () => linkAssignment(assignment.id, selectedId));

        card.addEventListener("dragstart", (event) => {
            event.dataTransfer.setData("text/plain", String(assignment.id));
            event.dataTransfer.effectAllowed = "link";
            card.classList.add("dragging");
        });
        card.addEventListener("dragend", () => card.classList.remove("dragging"));

        card.append(title, linkedTo, linkButton);
        assignmentList.append(card);
    });
}

async function linkAssignment(assignmentId, personId) {
    const assignment = assignments.find((item) => Number(item.id) === Number(assignmentId));
    const person = findPerson(personId);
    if (!assignment || !person) return;

    selectedId = person.id;

    try {
        await sendJson(`/api/assignments/${assignment.id}`, "PATCH", { contact_person_id: person.id });
        assignment.contact_person_id = person.id;
        renderAll();
        showMessage(`"${assignment.title}" is gekoppeld aan ${fullName(person)}.`);
    } catch (error) {
        renderAll();
        showMessage(error.message, true);
    }
}

async function unlinkAssignment(assignmentId) {
    const assignment = assignments.find((item) => Number(item.id) === Number(assignmentId));
    if (!assignment) return;

    try {
        await sendJson(`/api/assignments/${assignment.id}`, "PATCH", { contact_person_id: null });
        assignment.contact_person_id = null;
        renderAll();
        showMessage(`"${assignment.title}" is ontkoppeld.`);
    } catch (error) {
        showMessage(error.message, true);
    }
}

async function deletePerson(person) {
    if (!window.confirm(`Weet je zeker dat je ${fullName(person)} wilt verwijderen?`)) return;

    try {
        await sendJson(`/api/contact-persons/${person.id}`, "DELETE");
        persons = persons.filter((item) => Number(item.id) !== Number(person.id));
        // De database maakt de koppeling bij artikelen leeg, dus lokaal ook.
        assignments.forEach((assignment) => {
            if (Number(assignment.contact_person_id) === Number(person.id)) assignment.contact_person_id = null;
        });
        selectedId = null;
        renderAll();
        showMessage(`${fullName(person)} is verwijderd.`);
    } catch (error) {
        showMessage(error.message, true);
    }
}
