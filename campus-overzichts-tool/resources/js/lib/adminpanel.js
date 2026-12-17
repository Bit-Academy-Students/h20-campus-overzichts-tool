import { changeNavbarTitle } from "./changeTitle";

changeNavbarTitle("Admin Panel");

loadUsers("pending");
loadContractors();
loadArticles();
document.getElementById("articleSearch").addEventListener("input", filterArticlesByTitle);
document.getElementById("userBarSort").addEventListener("click", () => {
    cycleSort();
})

const companyDeleteToggle = document.getElementById("companyBarSort");
const companyManage = document.getElementById("companyManage");
companyDeleteToggle.textContent = "Bedrijf verwijderen";
companyDeleteToggle.setAttribute("aria-pressed", "false");
companyDeleteToggle.addEventListener("click", () => {
    const deleteMode = companyManage.classList.toggle("is-delete-mode");
    companyDeleteToggle.textContent = deleteMode ? "Klaar" : "Bedrijf verwijderen";
    companyDeleteToggle.setAttribute("aria-pressed", String(deleteMode));
});

async function loadUsers(filter) {
    const res = await fetch("/api/users");
    const data = await res.json();
    console.log(data);

    const maindiv = document.getElementById("userList");
    let filteredData = null;

    if (filter === "admin") {
        filteredData = data.filter((account) => {
            return (account.role === "admin");
        });
    } else if (filter === "municipality") {
        filteredData = data.filter((account) => {
            return (account.role === "municipality");
        });
    } else {
        filteredData = data.filter((account) => {
            return (account.role === "pending");
        });
    }

    maindiv.innerHTML = "";

    filteredData.forEach(account => {
        let setrole = "municipality";

        const card = document.createElement("div");
        const name = document.createElement("p");
        const eMail = document.createElement("p");
        const details = document.createElement("details");
        const summary = document.createElement("summary");
        const approve = document.createElement("button");
        const deny = document.createElement("button");

        name.textContent = `${account.first_name} ${account.last_name}`;
        eMail.textContent = account.email;
        summary.textContent = "Acties";
        approve.textContent = "Goedkeuren";
        deny.textContent = "Verwijder Gebruiker";

        if (account.role === "municipality") {
            setrole = "admin";
            approve.textContent = "Maak Admin";
        }

        card.setAttribute("class", "userCard");
        name.setAttribute("class", "userName");
        eMail.setAttribute("class", "userEmail");
        approve.setAttribute("class", "approveButton");
        deny.setAttribute("class", "denyButton");

        approve.addEventListener("click", async () => {
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const response = await fetch(`/api/users/${account.id}`, {
                method: "PATCH",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                },
                body: JSON.stringify({ role: setrole }),
            });

            if (response.ok) {
                loadUsers(filter);
            }

        });

        deny.addEventListener("click", async () => {
            const confirmed = window.confirm("Weet je zeker dat je dit account wilt verwijderen?");
            if (!confirmed) return;

            const token = document.querySelector('meta[name="csrf-token"]').content;
            const response = await fetch(`/api/users/${account.id}`, {
                method: "DELETE",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": token,
                },
            });

            if (response.ok) {
                loadUsers(filter);
            }
        });

        maindiv.appendChild(card);
        card.appendChild(name);
        card.appendChild(eMail);
        if (account.role != "admin") {
            card.appendChild(details);
            details.appendChild(summary);
            details.appendChild(approve);
            details.appendChild(deny);
        }
    });
    console.log(filteredData);
}

async function loadContractors() {
    const res = await fetch("/api/contractors");
    const data = await res.json();
    console.log(data);

    const maindiv = document.getElementById("companyList");
    maindiv.innerHTML = "";

    data.forEach((contractor) => {
        const card = document.createElement("div");
        const name = document.createElement("p");
        const eMail = document.createElement("p");
        const details = document.createElement("details");
        const summary = document.createElement("summary");
        const description = document.createElement("p");
        const contact = document.createElement("p");
        const location = document.createElement("p");
        const website = document.createElement("p");
        const remove = document.createElement("button");

        name.textContent = contractor.name;
        eMail.textContent = contractor.email ?? "Geen e-mailadres";
        summary.textContent = "Details";
        description.textContent = contractor.description ?? "Geen beschrijving";
        contact.textContent = contractor.phone ?? "Geen telefoonnummer";
        location.textContent = [contractor.address, contractor.city].filter(Boolean).join(", ") || "Geen adres";
        website.textContent = contractor.website ?? "Geen website";
        remove.type = "button";
        remove.className = "denyButton contractorDeleteButton";
        remove.textContent = "Verwijderen";
        remove.addEventListener("click", () => deleteContractor(contractor));

        card.setAttribute("class", "userCard");
        name.setAttribute("class", "userName");
        eMail.setAttribute("class", "userEmail");

        maindiv.appendChild(card);
        card.appendChild(name);
        card.appendChild(eMail);
        card.appendChild(details);
        details.appendChild(summary);
        details.appendChild(description);
        details.appendChild(contact);
        details.appendChild(location);
        details.appendChild(website);
        card.appendChild(remove);
    });
}

async function deleteContractor(contractor) {
    if (!window.confirm(`Weet je zeker dat je ${contractor.name} wilt verwijderen?`)) return;

    try {
        const response = await fetch(`/api/contractors/${contractor.id}`, {
            method: "DELETE",
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
            },
        });

        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            const validationErrors = Object.values(result.errors ?? {}).flat();
            throw new Error(validationErrors[0] ?? result.message ?? "Het bedrijf kon niet worden verwijderd.");
        }

        await loadContractors();
    } catch (error) {
        window.alert(error.message);
    }
}

async function loadArticles() {
    const maindiv = document.getElementById("articleList");
    maindiv.textContent = "Artikelen laden...";

    const articles = [];
    let page = 1;
    let lastPage = 1;

    do {
        const response = await fetch(`/api/assignments?per_page=100&page=${page}`, {
            headers: { "Accept": "application/json" },
        });
        if (!response.ok) {
            maindiv.textContent = "Artikelen konden niet worden geladen.";
            return;
        }

        const result = await response.json();
        articles.push(...(result.data ?? []));
        lastPage = result.last_page ?? 1;
        page += 1;
    } while (page <= lastPage);

    const availableTags = new Map();
    articles.forEach((article) => {
        (article.tags ?? []).forEach((tag) => availableTags.set(tag.id, tag.name));
    });

    maindiv.replaceChildren();
    articles.forEach((article) => {
        const card = document.createElement("details");
        const summary = document.createElement("summary");
        const form = document.createElement("form");
        const titleLabel = document.createElement("label");
        const titleInput = document.createElement("input");
        const tagsLabel = document.createElement("p");
        const tagsSelect = document.createElement("select");
        const actions = document.createElement("div");
        const save = document.createElement("button");
        const remove = document.createElement("button");

        card.className = "articleAdminCard";
        card.dataset.articleTitle = (article.title ?? "").toLowerCase();
        summary.textContent = article.title ?? "Untitled article";
        form.className = "articleAdminForm";
        titleLabel.textContent = "Titel";
        titleInput.type = "text";
        titleInput.value = article.title ?? "";
        titleInput.required = true;
        titleInput.maxLength = 200;
        titleLabel.appendChild(titleInput);

        tagsLabel.textContent = "Selecteer Tags";
        tagsSelect.multiple = true;
        tagsSelect.setAttribute("aria-label", `Tags voor ${article.title ?? "artikel"}`);
        availableTags.forEach((name, id) => {
            const option = document.createElement("option");
            option.value = id;
            option.textContent = name;
            option.selected = (article.tags ?? []).some((tag) => Number(tag.id) === Number(id));
            tagsSelect.appendChild(option);
        });

        actions.className = "articleAdminActions";
        save.type = "submit";
        save.className = "articleSaveButton";
        save.textContent = "Opslaan";
        remove.type = "button";
        remove.textContent = "Verwijderen";
        remove.className = "denyButton";

        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const update = await fetch(`/api/assignments/${article.id}`, {
                method: "PATCH",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                },
                body: JSON.stringify({
                    title: titleInput.value.trim(),
                    tags: Array.from(tagsSelect.selectedOptions, (option) => Number(option.value)),
                }),
            });

            if (update.ok) {
                await loadArticles();
            } else {
                window.alert("Artikel kon niet worden opgeslagen.");
            }
        });

        remove.addEventListener("click", async () => {
            if (!window.confirm(`Weet je zeker dat je “${article.title}” wilt verwijderen?`)) return;

            const token = document.querySelector('meta[name="csrf-token"]').content;
            const deletion = await fetch(`/api/assignments/${article.id}`, {
                method: "DELETE",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": token,
                },
            });

            if (deletion.ok) {
                await loadArticles();
            } else {
                window.alert("Artikel kon niet worden verwijderd.");
            }
        });

        actions.append(save, remove);
        form.append(titleLabel, tagsLabel, tagsSelect, actions);
        card.append(summary, form);
        maindiv.appendChild(card);
    });
    filterArticlesByTitle();
}

function filterArticlesByTitle() {
    const search = document.getElementById("articleSearch").value.trim().toLowerCase();
    document.querySelectorAll(".articleAdminCard").forEach((card) => {
        card.hidden = !card.dataset.articleTitle.includes(search);
    });
}


function cycleSort() {
    const button = document.getElementById("userBarSort");
    let filter;

    if (button.textContent === "Pending") {
        button.textContent = "Beheerder";
        filter = "municipality";
    } else if (button.textContent === "Beheerder") {
        button.textContent = "Administrator";
        filter = "admin";
    } else {
        button.textContent = "Pending";
        filter = "pending";
    }

    loadUsers(filter);
}
