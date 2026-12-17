<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tech Campus - Artikel aanmaken</title>
    @vite([
        'resources/css/components/navbar.css',
        'resources/js/lib/navbar.js',
        'resources/css/create.css',
        'resources/js/lib/create.js',
    ])
</head>

<body>
    <x-navbar />
    <main class="create-page">
        <header class="page-heading">
            <h1>Artikel aanmaken</h1>
        </header>

        <form id="articleForm" class="article-form">
            <div class="field-group">
                <label for="articleTitle">Titel</label>
                <input id="articleTitle" name="title" type="text" maxlength="200" placeholder="Geef je artikel een duidelijke titel" required>
            </div>

            <div class="field-group">
                <label for="articleText">Artikeltekst</label>
                <textarea id="articleText" name="description" rows="12" placeholder="Schrijf hier je artikel..." required></textarea>
            </div>

            <fieldset class="field-group tag-group">
                <legend>Tags <span>(kies maximaal 3)</span></legend>
                <div id="tagOptions" class="tag-options" aria-describedby="tagHelp">
                    <p class="loading-tags">Tags laden...</p>
                </div>
                <button id="toggleTagForm" class="add-tag-button" type="button" aria-expanded="false" aria-controls="addTagPanel">+ Nieuwe tag toevoegen</button>
                <div id="addTagPanel" class="add-tag-panel" hidden>
                    <label for="newTagName">Naam van de nieuwe tag</label>
                    <div class="add-tag-controls">
                        <input id="newTagName" type="text" maxlength="50" placeholder="Bijvoorbeeld: Duurzaamheid">
                        <button id="saveNewTag" class="save-tag-button" type="button">Tag opslaan</button>
                    </div>
                    <p id="tagMessage" class="tag-message" role="status" aria-live="polite"></p>
                </div>
                <p id="tagHelp" class="field-hint">Kies tags waarmee lezers dit artikel kunnen vinden.</p>
            </fieldset>

            <p id="formMessage" class="form-message" role="status" aria-live="polite"></p>
            <button id="submitArticle" class="submit-button" type="submit">Artikel aanmaken</button>
        </form>

        <section class="contractor-section" aria-labelledby="contractorHeading">
            <header class="contractor-heading">
                <h1 id="contractorHeading">Nieuwe opdrachtnemer</h1>
            </header>
            <form id="contractorForm" class="article-form">
                <div class="field-group">
                    <label for="contractorName">Naam</label>
                    <input id="contractorName" name="name" type="text" maxlength="150" required>
                </div>
                <div class="field-group">
                    <label for="contractorAddress">Locatie / adres</label>
                    <input id="contractorAddress" name="address" type="text" maxlength="255" required>
                </div>
                <div class="field-group">
                    <label for="contractorWebsite">Website</label>
                    <input id="contractorWebsite" name="website" type="url" maxlength="255" placeholder="https://voorbeeld.nl">
                </div>
                <div class="contractor-coordinate-fields">
                    <div class="field-group">
                        <label for="contractorLatitude">Latitude</label>
                        <input id="contractorLatitude" name="latitude" type="number" min="-90" max="90" step="any" placeholder="52.519084" required>
                    </div>
                    <div class="field-group">
                        <label for="contractorLongitude">Longitude</label>
                        <input id="contractorLongitude" name="longitude" type="number" min="-180" max="180" step="any" placeholder="4.973111" required>
                    </div>
                </div>
                <p id="contractorMessage" class="form-message" role="status" aria-live="polite"></p>
                <button id="submitContractor" class="submit-button" type="submit">Opdrachtnemer aanmaken</button>
            </form>
        </section>
    </main>
</body>

</html>

