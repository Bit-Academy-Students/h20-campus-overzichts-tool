import { changeNavbarTitle } from "./changeTitle.js";

loadLocations();
changeNavbarTitle("Partner Map");

async function loadLocations() {
    //const maindiv = document.getElementById("list");
    const res = await fetch("api/contractors");
    const data = await res.json();
    console.log(data);

    //for (let i = 0; i < data.length; i++) {
    //    const cardDiv = document.createElement("div");
    //    const title = document.createElement("p");
    //    
//
    //    cardDiv.addEventListener("click", () => {
    //        console.log("yes");
    //    });
    //}
    
}

function setWorldPin(latitude, longtitude) {
    const range = 0.02;

    const borderbox = [
        longtitude - range,
        latitude - range,
        longtitude + range,
        latitude + range,
    ].join(",");

    const src = `https://www.openstreetmap.org/export/embed.html?bbox=${borderbox}&layer=mapnik&marker=${latitude},${longtitude}`;

    document.getElementById("map").src = src;
}
