<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    <title>Tech Campus - Dashboard</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite([
        'resources/css/dashboard.css',
        'resources/js/lib/dashboard.js',
        'resources/css/components/navbar.css',
        'resources/js/lib/navbar.js',
    ])
</head>

<body data-current-user-id="{{ auth()->id() }}">
    <x-navbar />
    <div id="rowlayout">
        <div id="articlesearch">
            <div id="articleinputDiv">
                <input id="articleinput" type="text" placeholder="Zoek Artikels">
                <button id="articlesort">Name</button>
            </div>
            <div id="articlelist"></div>
            <div id="welcome">
                <p id="welcomemessage">Welkom Terug!</p>
                <p id="username">{{ auth()->user()->first_name }}</p>
            </div>
        </div>
        <div id="display">
            <article id="articleContent" aria-live="polite"></article>
            <section id="assignMenuContent" aria-hidden="true" aria-label="Opdrachtmenu">
                <p class="assign-menu-instructions">Sleep een bedrijf naar het vak om het aan dit artikel te koppelen.</p>
                <div id="assignmentDropZone" aria-label="Sleep hier een bedrijf naartoe">
                    <p class="drop-zone-placeholder">Selecteer eerst een artikel.</p>
                </div>
                <p id="assignmentMessage" role="status" aria-live="polite"></p>
            </section>
            <div id="displayControls">
                <button id="openAssignMenu" type="button" aria-expanded="false" aria-controls="assignMenuContent">Opdrachtmenu</button>
                <button id="claimAssignment" type="button" disabled>Artikel claimen</button>
            </div>
            <p id="claimMessage" role="status" aria-live="polite"></p>
        </div>
        <div id="companysearch">
            <input id="companyinput" type="text" placeholder="Zoek Bedrijven">
            <div id="companylist"></div>
        </div>
    </div>
</body>

</html>
