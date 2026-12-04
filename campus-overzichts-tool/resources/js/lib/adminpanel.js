import { changeNavbarTitle } from "./changeTitle"; 

changeNavbarTitle("Admin Panel");
loadPendingUsers();

async function loadPendingUsers() {
    const res = await fetch("/api/users");
    const data = await res.json();
    console.log(data);

    const pendingAccounts = data.filter((account) => {
        return(account.role === "pending");
    });

    console.log(pendingAccounts);
    
}