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
                <iframe id="map" src="https://www.openstreetmap.org/export/embed?bbox=4.9439334869384775%2C52.505982369321565%2C5.00229835510254%2C52.53220068377825&amp;layer=mapnik&marker=52.519084,4.973111"></iframe>
            </div>
        </div>
        <div id="listDisplay">
            <div id="list">
                
            </div>
        </div>
    </div>
</body>

</html>