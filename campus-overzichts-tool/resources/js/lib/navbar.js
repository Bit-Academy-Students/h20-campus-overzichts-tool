document.getElementById("accountBtn").addEventListener("click", () =>{
    dropDownMenu();
});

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
