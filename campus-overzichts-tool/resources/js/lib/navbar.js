document.getElementById("accountBtn")?.addEventListener("click", dropDownMenu);

let isDropDownActive = false;

function dropDownMenu() {
    const maindiv = document.getElementById("dropDown");
    if (isDropDownActive) {
        maindiv.setAttribute("class", "inactive")
        isDropDownActive = false;
    } else {
        maindiv.setAttribute("class", "active")
        isDropDownActive = true;
    }
}

function initnavbar() {
    const navbody = document.getElementById('navbody');
    const displacement = document.getElementById('displacement');

    if (!navbody || !displacement) return;

    const updateDisplacementHeight = () => {
        displacement.style.height = `${navbody.getBoundingClientRect().height}px`;
    };

    updateDisplacementHeight();
    new ResizeObserver(updateDisplacementHeight).observe(navbody);
}

initnavbar();

function initSettings() {
    const overlay = document.getElementById("settingsOverlay");
    const openButton = document.getElementById("settingBtn");
    const closeButton = document.getElementById("settingsClose");
    const form = document.getElementById("settingsForm");
    const darkModeToggle = document.getElementById("darkModeToggle");
    const message = document.getElementById("settingsMessage");
    const logo = document.getElementById("navlogo");

    if (!overlay || !openButton || !form || !darkModeToggle || !message) return;

    const storedMode = localStorage.getItem("campus-dark-mode");
    const savedMode = storedMode === null ? true : storedMode === "true";
    darkModeToggle.checked = savedMode;
    document.body.classList.toggle("dark-mode", savedMode);
    if (logo) logo.src = savedMode ? logo.dataset.blackLogo : logo.dataset.whiteLogo;

    const closeSettings = () => {
        overlay.classList.remove("is-open");
        overlay.setAttribute("aria-hidden", "true");
        openButton.focus();
    };

    openButton.addEventListener("click", () => {
        document.getElementById("dropDown")?.classList.remove("active");
        overlay.classList.add("is-open");
        overlay.setAttribute("aria-hidden", "false");
        message.textContent = "";
        document.getElementById("settingsFirstName")?.focus();
    });
    closeButton?.addEventListener("click", closeSettings);
    overlay.addEventListener("click", (event) => {
        if (event.target === overlay) closeSettings();
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && overlay.classList.contains("is-open")) closeSettings();
    });

    darkModeToggle.addEventListener("change", () => {
        document.body.classList.toggle("dark-mode", darkModeToggle.checked);
        if (logo) logo.src = darkModeToggle.checked ? logo.dataset.blackLogo : logo.dataset.whiteLogo;
        localStorage.setItem("campus-dark-mode", String(darkModeToggle.checked));
    });

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        message.textContent = "Opslaan...";
        message.classList.remove("is-error");

        try {
            const response = await fetch("/api/profile", {
                method: "PATCH",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content ?? "",
                },
                body: JSON.stringify({
                    first_name: form.elements.first_name.value.trim(),
                    last_name: form.elements.last_name.value.trim(),
                    email: form.elements.email.value.trim(),
                }),
            });
            const result = await response.json();
            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat();
                throw new Error(errors[0] ?? result.message ?? "Instellingen konden niet worden opgeslagen.");
            }
            message.textContent = "Instellingen opgeslagen.";
        } catch (error) {
            message.textContent = error.message;
            message.classList.add("is-error");
        }
    });
}

initSettings();
