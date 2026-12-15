<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tech Campus - Contactpersonen</title>
    @vite([
    'resources/css/components/navbar.css',
    'resources/js/lib/navbar.js',
    'resources/css/contactpersons.css',
    'resources/js/lib/contactpersons.js',
    ])
</head>

<body>
    <x-navbar />
    <div id="display">
        <div id="personManage" class="sidePanel">
            <div class="panelBar">
                <input id="personSearch" class="panelSearch" type="search" placeholder="Zoek contactpersoon..." aria-label="Zoek contactpersonen op naam of bedrijf">
                <a class="pinkButton" href="{{ route('contactpersons.create') }}">+ Nieuw</a>
            </div>
            <div id="personList" class="panelList">
                <p class="emptyText">Contactpersonen laden...</p>
            </div>
        </div>

        <div id="personDetail">
            <div id="detailContent"></div>
            <p id="personMessage" class="statusMessage" role="status" aria-live="polite"></p>
        </div>

        <div id="assignmentManage" class="sidePanel">
            <div class="panelBar">
                <p class="panelBarTitle">Artikelen</p>
                <input id="assignmentSearch" class="panelSearch" type="search" placeholder="Zoek op titel..." aria-label="Zoek artikelen op titel">
            </div>
            <div id="assignmentList" class="panelList">
                <p class="emptyText">Artikelen laden...</p>
            </div>
        </div>
    </div>
</body>

</html>
