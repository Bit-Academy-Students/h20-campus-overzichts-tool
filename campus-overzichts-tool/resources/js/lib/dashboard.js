const userId = document.querySelector('meta[name="user-id"]')?.content;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? "";

// Set met de ids van de favoriete assignments van de ingelogde user
let favoriteIds = new Set();

loadFavorites().then(() => searchArticles());

async function loadFavorites() {
    if (!userId) return;
    const res = await fetch(`/api/users/${userId}/favorites`, {
        headers: { "Accept": "application/json" },
    });
    if (!res.ok) return;
    const favorites = await res.json();
    favoriteIds = new Set(favorites.map((fav) => fav.id));
}

document.getElementById("articleinput").addEventListener("input", refreshArticles);

document.getElementById("articlesort").addEventListener("click", () => {
    setArticleSort();
});

document.getElementById("companyinput").addEventListener("input", (event) => {
    renderCompanies(event.target.value);
});

const claimButton = document.getElementById("claimAssignment");
const claimMessage = document.getElementById("claimMessage");
const currentUserId = Number(document.body.dataset.currentUserId);
const assignmentDropZone = document.getElementById("assignmentDropZone");
const assignmentMessage = document.getElementById("assignmentMessage");
let selectedArticle = null;
let claimMessageTimer;

function setClaimMessage(text, clearAfter = 0) {
    clearTimeout(claimMessageTimer);
    claimMessage.textContent = text;

    if (clearAfter) {
        claimMessageTimer = setTimeout(() => {
            if (claimMessage.textContent === text) claimMessage.textContent = "";
        }, clearAfter);
    }
}

claimButton.addEventListener("click", toggleSelectedArticleClaim);
document.getElementById("openAssignMenu").addEventListener("click", () => {
    const display = document.getElementById("display");
    const button = document.getElementById("openAssignMenu");
    const isOpen = display.classList.toggle("assign-menu-open");

    button.setAttribute("aria-expanded", String(isOpen));
    document.getElementById("assignMenuContent").setAttribute("aria-hidden", String(!isOpen));
});

assignmentDropZone.addEventListener("dragover", (event) => {
    event.preventDefault();
    event.dataTransfer.dropEffect = "copy";
    assignmentDropZone.classList.add("is-drag-over");
});

assignmentDropZone.addEventListener("dragleave", (event) => {
    if (!assignmentDropZone.contains(event.relatedTarget)) {
        assignmentDropZone.classList.remove("is-drag-over");
    }
});

assignmentDropZone.addEventListener("drop", async (event) => {
    event.preventDefault();
    assignmentDropZone.classList.remove("is-drag-over");

    if (!selectedArticle) {
        setAssignmentMessage("Selecteer eerst een artikel.");
        return;
    }

    const companyType = event.dataTransfer.getData("company/type");
    const companyId = Number(event.dataTransfer.getData("company/id"));
    const company = companies.find((item) => item.type === companyType && item.id === companyId);

    if (!company) {
        setAssignmentMessage("Dit bedrijf kon niet worden gevonden.");
        return;
    }

    await assignCompanyToArticle(company);
});

async function searchArticles(search = "", sortByName = true) {
    const res = await fetch("/api/assignments");
    const response  = await res.json();
    const data = response.data;
    
    const maindiv = document.getElementById("articlelist");
    maindiv.innerHTML = "";
    const filteredData = data.filter((article) => {
        const tagNames = (article.tags ?? []).map((tag) =>
            typeof tag === "string" ? tag : tag.name
        ).filter(Boolean);

        if (sortByName) {
            return (article.title ?? "").toLowerCase().includes(search.toLowerCase());
        }
        return tagNames.some((tag) => tag.toLowerCase().includes(search.toLowerCase()));
    });

    // Favorieten bovenaan, verder blijft de volgorde van de API behouden
    filteredData.sort((a, b) => Number(favoriteIds.has(b.id)) - Number(favoriteIds.has(a.id)));

    const selectedId = document.getElementById("articleContent").dataset.articleId;
    
    for (let i = 0; i < filteredData.length; i++) {
        const article = filteredData[i];
        const articleDiv = document.createElement("div");
        const titleContainer = document.createElement("div");
        const favContainer = document.createElement("div");
        const tagsContainer = document.createElement("div");
        const title = document.createElement("h4");
        const tagslabel = document.createElement("p");
        const tags = document.createElement("p");
        const favButton = document.createElement("input");

        articleDiv.setAttribute("class", "articleDiv");
        if (String(article.id) === selectedId) {
            articleDiv.classList.add("selected");
        }

        articleDiv.addEventListener("click", () => {
            document.querySelectorAll(".articleDiv.selected").forEach((selectedArticle) => {
                selectedArticle.classList.remove("selected");
            });
            articleDiv.classList.add("selected");
            selectedArticle = filteredData[i];
            setClaimMessage("");
            displayContent(filteredData[i]);
            updateClaimButton();
            renderAssignmentDropZone();
        });

        titleContainer.setAttribute("class", "titleContainer")
        favContainer.setAttribute("class", "favContainer");
        tagsContainer.setAttribute("class", "tagsContainer")
        title.setAttribute("class", "articleTitle");
        title.textContent = article.title ?? "";
        tagslabel.setAttribute("class", "tagslabel");
        tagslabel.textContent = "Tags: ";
        tags.setAttribute("class", "articleTags");

        const tagNames = (article.tags ?? []).map((tag) =>
            typeof tag === "string" ? tag : tag.name
        ).filter(Boolean);
        tags.textContent = tagNames.join(", ");
        
        favButton.setAttribute("class", "favButton");
        favButton.setAttribute("type", "checkbox");
        favButton.setAttribute("aria-label", `${article.title ?? "Assignment"} als favoriet markeren`);
        favButton.checked = favoriteIds.has(article.id);

        // Klik op het knopje moet het artikel niet ook selecteren
        favButton.addEventListener("click", (event) => event.stopPropagation());
        favButton.addEventListener("change", () => {
            setFavorite(article.id, favButton.checked, favButton);
        });

        maindiv.appendChild(articleDiv);
        articleDiv.appendChild(titleContainer);
        articleDiv.appendChild(favContainer);
        titleContainer.appendChild(title);
        titleContainer.appendChild(tagsContainer);
        favContainer.appendChild(favButton);
        tagsContainer.appendChild(tagslabel);
        tagsContainer.appendChild(tags);
    }
}

let companies = [];
let draggedCompany = null;

async function searchCompanies() {
    const companyList = document.getElementById("companylist");

    try {
        const response = await fetch("/api/companies", {
            headers: { Accept: "application/json" },
        });
        if (!response.ok) throw new Error("Bedrijven konden niet worden geladen.");

        companies = await response.json();
        renderCompanies(document.getElementById("companyinput").value);
    } catch (error) {
        companyList.replaceChildren();
        const message = document.createElement("p");
        message.className = "company-message";
        message.textContent = error.message;
        companyList.append(message);
    }
}

function renderCompanies(search = "") {
    const companyList = document.getElementById("companylist");
    const query = search.trim().toLocaleLowerCase();
    const filteredCompanies = companies.filter((company) =>
        (company.name ?? "").toLocaleLowerCase().includes(query)
    );

    companyList.replaceChildren();

    if (!filteredCompanies.length) {
        const message = document.createElement("p");
        message.className = "company-message";
        message.textContent = query ? "Geen bedrijven gevonden." : "Er zijn nog geen bedrijven.";
        companyList.append(message);
        return;
    }

    filteredCompanies.forEach((company) => {
        const card = document.createElement("article");
        card.className = "company-card";
        card.draggable = true;
        card.dataset.companyId = `${company.type}-${company.id}`;
        card.dataset.companyType = company.type;
        card.dataset.companyRecordId = company.id;

        const name = document.createElement("h3");
        name.className = "company-card-name";
        name.textContent = company.name ?? "Naamloos bedrijf";

        const type = document.createElement("span");
        type.className = "company-card-type";
        type.textContent = company.type === "contractor" ? "Opdrachtnemer" : "Opdrachtgever";

        card.append(name, type);
        card.addEventListener("dragstart", (event) => {
            draggedCompany = card;
            card.classList.add("is-dragging");
            event.dataTransfer.effectAllowed = "move";
            event.dataTransfer.setData("text/plain", card.dataset.companyId);
            event.dataTransfer.setData("company/type", card.dataset.companyType);
            event.dataTransfer.setData("company/id", card.dataset.companyRecordId);
        });
        card.addEventListener("dragend", () => {
            card.classList.remove("is-dragging");
            draggedCompany = null;
        });
        card.addEventListener("dragover", (event) => {
            event.preventDefault();
            event.dataTransfer.dropEffect = "move";
        });
        card.addEventListener("drop", (event) => {
            event.preventDefault();
            if (!draggedCompany || draggedCompany === card) return;

            const bounds = card.getBoundingClientRect();
            const insertAfter = event.clientY > bounds.top + bounds.height / 2;
            companyList.insertBefore(draggedCompany, insertAfter ? card.nextSibling : card);
        });
        companyList.append(card);
    });
}

function displayContent(article) {
    const maindiv = document.getElementById("articleContent");
    maindiv.replaceChildren();

    const title = document.createElement("h2");
    const desc = document.createElement("p");

    title.textContent = article.title ?? "Untitled assignment";
    desc.textContent = article.description ?? "No description available.";

    maindiv.dataset.articleId = article.id;
    maindiv.append(title, desc);
}

function setFavorites(id, title, add) {
    if (add) {
        console.log(`${id} ${title} added`);
    } else {
        console.log(`${id} ${title} removed`)
    }
}

function setArticleSort() {
    const sortbutton = document.getElementById("articlesort");
    const search = document.getElementById("articleinput").value.toLowerCase();
    console.log(search);

    if (sortbutton.textContent === "Name") {
        sortbutton.textContent = "Tags";
        searchArticles(search, false);
    } else {
        sortbutton.textContent = "Name";
        searchArticles(search, true);
    }
}

