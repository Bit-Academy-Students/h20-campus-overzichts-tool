import { changeNavbarTitle } from "./changeTitle";

changeNavbarTitle("Admin Panel");

loadUsers("pending");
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
        const card = document.createElement("div");
        const name = document.createElement("p");
        const lastName = document.createElement("p");
        const eMail = document.createElement("p");
        const details = document.createElement("details");
        const summary = document.createElement("summary");
        const approve = document.createElement("button");
        const deny = document.createElement("button");

        name.textContent = account.first_name;
        lastName.textContent = account.last_name;
        eMail.textContent = account.email;
        summary.textContent = "Acties";
        approve.textContent = "Goedkeuren";
        deny.textContent = "Foutkeuren";

        card.setAttribute("class", "userCard");
        name.setAttribute("class", "userName");
        lastName.setAttribute("class", "userLastName");
        eMail.setAttribute("class", "userEmail");
        approve.setAttribute("class", "approveButton");
        deny.setAttribute("class", "denyButton");

        approve.addEventListener("click", () => {
            const res = fetch("/login", {
                method: "PATCH",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": token,
                },
                body: JSON.stringify(stringifyJSON),
            });

        });

        deny.addEventListener("click", () => {

        });

        maindiv.appendChild(card);
        card.appendChild(name);
        card.appendChild(lastName);
        card.appendChild(eMail);

        if (filter == "pending") {
            card.appendChild(details);
            details.appendChild(summary);
            details.appendChild(approve);
            details.appendChild(deny);
        }
    });
    console.log(filteredData);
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
