<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tech Campus - Account in behandeling</title>
    @vite('resources/css/signuppage.css')
</head>

<body>
    <div id="info">
        <div id="filter">
            <div id="titlehead">
                <h1>Welkom!</h1>
                <h2>Tech Campus Management Tool</h2>
                <p>De campus biedt een diverse mix aan bedrijven. Van kinderopvang en onderwijsinstellingen tot innovatieve start-ups en techbedrijven. Veel van deze bedrijven richten zich op E-sports, onderwijs, gaming en creative tech. Ze inspireren elkaar voortdurend. Er wordt regelmatig samengewerkt met onderwijsinstellingen door Living Labs te creëren of specifieke opdrachten aan studenten uit te zetten. Door de frequente samenwerkingen zijn de bedrijfsruimtes op de campus enorm populair.</p>
                <div id="socials">
                    <a id="web" class="socialbtn" href="https://campus.purmerend.nl/" target="blank_">
                        <img src="{{ asset('icons/website.svg') }}" alt="website">
                    </a>
                    <a id="linkedIn" class="socialbtn" href="https://www.linkedin.com/company/e-sports-tech-campus/" target="blank_">
                        <img src="{{ asset('icons/linkedin.svg') }}" alt="linkedin">
                    </a>
                    <a id="instagram" class="socialbtn" href="https://www.instagram.com/esports_tech_campus_purmerend/" target="blank_">
                        <img src="{{ asset('icons/instagram.svg') }}" alt="instagram">
                    </a>
                </div>
            </div>
        </div>
    </div>
    <main id="formdiv">
        <h1>Account in behandeling</h1>
        <p>Je account wordt gereviewd. Neem contact op met een administrator om je account goedgekeurd te krijgen.</p>
        <a class="pending-page-button" href="{{ route('loginpage') }}">Terug naar inloggen</a>
        <div id="trademark">
            <img src="{{ asset('icons/purmerendLogo.svg') }}" alt="Gemeente Purmerend" id="purmerend">
            <img src="{{ asset('images/ETC logo zwart.png') }}" alt="Tech Campus" id="techCampus">
        </div>
    </main>
</body>
</html>