import { changeNavbarTitle } from "./changeTitle";

changeNavbarTitle("Admin Panel");

loadUsers("pending");
loadContractors();
document.getElementById("userBarSort").addEventListener("click", () => {
    cycleSort();
})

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

        name.textContent = contractor.name;
        eMail.textContent = contractor.email ?? "Geen e-mailadres";
        summary.textContent = "Details";
        description.textContent = contractor.description ?? "Geen beschrijving";
        contact.textContent = contractor.phone ?? "Geen telefoonnummer";
        location.textContent = [contractor.address, contractor.city].filter(Boolean).join(", ") || "Geen adres";
        website.textContent = contractor.website ?? "Geen website";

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


