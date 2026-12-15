<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tech Campus - Contactpersoon aanmaken</title>
    @vite([
    'resources/css/components/navbar.css',
    'resources/js/lib/navbar.js',
    'resources/css/contactpersons.css',
    'resources/js/lib/contactpersoncreate.js',
    ])
</head>

<body>
    <x-navbar />
    <div id="display">
        <main id="formManage">
            <form id="personForm" class="personForm">
                <header class="formHeading">
                    <h1>Contactpersoon aanmaken</h1>
                    <p>Koppel een nieuwe contactpersoon aan een client of contractor.</p>
                </header>

                <div class="fieldRow">
                    <div class="fieldGroup">
                        <label for="firstName">Voornaam</label>
                        <input id="firstName" name="first_name" type="text" maxlength="100" required>
                    </div>
                    <div class="fieldGroup">
                        <label for="lastName">Achternaam</label>
                        <input id="lastName" name="last_name" type="text" maxlength="100" required>
                    </div>
                </div>

                <div class="fieldGroup">
                    <label for="jobTitle">Functie <span>(optioneel)</span></label>
                    <input id="jobTitle" name="job_title" type="text" maxlength="100">
                </div>

                <div class="fieldRow">
                    <div class="fieldGroup">
                        <label for="email">E-mailadres <span>(optioneel)</span></label>
                        <input id="email" name="email" type="email" maxlength="255">
                    </div>
                    <div class="fieldGroup">
                        <label for="phone">Telefoonnummer <span>(optioneel)</span></label>
                        <input id="phone" name="phone" type="tel" maxlength="30">
                    </div>
                </div>

                <div class="fieldGroup">
                    <span class="fieldLabel">Bedrijf</span>
                    <p id="selectedCompany" class="selectedCompany">Nog geen bedrijf gekozen. Kies rechts een client of contractor.</p>
                </div>

                <p id="formMessage" class="statusMessage" role="status" aria-live="polite"></p>

                <div class="formActions">
                    <button id="submitPerson" class="pinkButton" type="submit">Contactpersoon aanmaken</button>
                    <a class="textLink" href="{{ route('contactpersons') }}">Naar overzicht</a>
                </div>
            </form>
        </main>

        <aside id="companyPicker" class="sidePanel">
            <div class="panelBar">
                <p class="panelBarTitle">Bedrijven</p>
                <button id="companyType" class="pinkButton" type="button">Clients</button>
            </div>
            <input id="companySearch" class="panelSearch" type="search" placeholder="Zoek bedrijf..." aria-label="Zoek bedrijven op naam">
            <div id="companyPickList" class="panelList">
                <p class="emptyText">Bedrijven laden...</p>
            </div>
        </aside>
    </div>
</body>

</html>
