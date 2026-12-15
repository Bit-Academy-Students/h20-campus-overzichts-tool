<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Campus - Map Waterland</title>
    @vite([
    'resources/css/components/navbar.css',
    'resources/js/lib/navbar.js',
    'resources/css/waterlandmap.css',
    'resources/js/lib/waterlandmap.js',
    ])
</head>

<body>
    <x-navbar />
    <div id="display">
        <div id="mapDisplay">
            <div class="mapContainer">
                <div id="map" role="application" aria-label="Kaart met opdrachtnemers"></div>
            </div>
        </div>
        <div id="listDisplay">
            <div id="list">
                <button id="showAllContractors" class="contractor-map-item contractor-map-all" type="button">Alle opdrachtnemers bekijken</button>
            </div>
        </div>
    </div>
</body>

</html>
