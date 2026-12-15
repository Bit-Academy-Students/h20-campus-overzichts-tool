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

document.getElementById("openAssignMenu").addEventListener("click", () => {
    const display = document.getElementById("display");
    const button = document.getElementById("openAssignMenu");
    const isOpen = display.classList.toggle("assign-menu-open");

    button.setAttribute("aria-expanded", String(isOpen));
    button.textContent = isOpen ? "Close Assignment" : "Assignment";
    document.getElementById("assignMenuContent").setAttribute("aria-hidden", String(!isOpen));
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
            displayContent(filteredData[i]);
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

async function searchCompanies() {
    const res = await fetch("");
    const data = res.json();
    console.log(data)
    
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

    if (article.contact_person_id) {
        displayContactPerson(article);
    }
}

async function displayContactPerson(article) {
    const res = await fetch(`/api/contact-persons/${article.contact_person_id}`, {
        headers: { "Accept": "application/json" },
    });
    if (!res.ok) return;

    const person = await res.json();
    const maindiv = document.getElementById("articleContent");

    // Ondertussen een ander artikel aangeklikt? Dan niets tonen.
    if (maindiv.dataset.articleId !== String(article.id)) return;

    const heading = document.createElement("h3");
    const info = document.createElement("p");

    heading.textContent = "Contactpersoon";
    info.textContent = [
        `${person.first_name} ${person.last_name}`,
        person.job_title,
        person.email,
        person.phone,
    ].filter(Boolean).join("\n");

    maindiv.append(heading, info);
}

async function setFavorite(assignmentId, add, checkbox) {
    checkbox.disabled = true;

    const url = add
        ? `/api/users/${userId}/favorites`
        : `/api/users/${userId}/favorites/${assignmentId}`;

    try {
        const res = await fetch(url, {
            method: add ? "POST" : "DELETE",
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: add ? JSON.stringify({ assignment_id: assignmentId }) : undefined,
        });

        // 404 bij verwijderen = was al geen favoriet, dus ook goed
        if (!res.ok && !(res.status === 404 && !add)) {
            throw new Error(`Status ${res.status}`);
        }

        if (add) {
            favoriteIds.add(assignmentId);
        } else {
            favoriteIds.delete(assignmentId);
        }

        refreshArticles();
    } catch (error) {
        console.error("Favoriet opslaan mislukt:", error);
        checkbox.checked = !add; // terugzetten naar vorige staat
    } finally {
        checkbox.disabled = false;
    }
}

// Lijst opnieuw tonen met de huidige zoekterm en sortering
function refreshArticles() {
    const sortByName = document.getElementById("articlesort").textContent === "Name";
    const search = document.getElementById("articleinput").value.toLowerCase();
    searchArticles(search, sortByName);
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

