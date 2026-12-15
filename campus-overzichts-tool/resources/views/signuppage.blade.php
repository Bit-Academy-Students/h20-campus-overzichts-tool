<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}"> 
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tech Campus - Sign In</title>
    @vite([
    'resources/css/signuppage.css',
    'resources/js/lib/signuppage.js',
    ])
</head>

<body>
    <div id="info">
        <div id="filter">
            <div id="titlehead">
                <h1>Welkom!</h1>
                <h2>Tech Campus Management Tool</h2>
                <p>De campus biedt een diverse mix aan bedrijven. Van kinderopvang en onderwijsinstellingen tot innovatieve start-ups en techbedrijven. Veel van deze bedrijven richten zich op E-sports, onderwijs, gaming en creative tech. Ze inspireren elkaar voortdurend. Er wordt regelmatig samengewerkt met onderwijsinstellingen door Living Labs te creëren of specifieke opdrachten aan studenten uit te zetten. Door de frequente samenwerkingen zijn de bedrijfsruimtes op de campus enorm populair. </p>
                <div id="socials">
                    <a id="web" class="socialbtn" href="https://campus.purmerend.nl/" target="blank_">
                        <img src="{{ asset('icons/website.svg') }}" alt="website">
                    </a>
                    <a id="linkedIn" class="socialbtn" href="https://www.linkedin.com/company/e-sports-tech-campus/" target="blank_">
                        <img src="{{ asset('icons/linkedin.svg') }}" alt="linkedin">
                    </a>
                    <a id="instagram" class="socialbtn" href="https://www.instagram.com/esports_tech_campus_purmerend/" target="blank_">
                        <img src="{{ asset('icons/instagram.svg') }}" alt="insta">
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div id="formdiv">
        <h1>Sign up</h1>
        <form id="form">
            <div id="namealign">
                <div class="align">
                    <label for="name">Naam:</label>
                    <input type="text" name="name" id="firstname">
                </div>
                <div class="align">
                    <label for="surname">Achternaam:</label>
                    <input type="text" name="surname" id="surname">
                </div>
            </div>
            <div id="emailAlign">
                <div class="vertAlign">
                    <label for="email">E-Mail:</label>
                    <input type="email" name="email" id="email">
                    <p id="emailMessage" style="display: none;" class="errorMessage"></p>
                </div>
                <div class="vertAlign">
                    <label for="password">Wachtwoord:</label>
                    <input type="password" name="password" id="password">
                    <p id="passwordMessage" style="display: none;" class="errorMessage"></p>
                </div>
            </div>
            <div>
                <label for="remember">Herinner mij:</label>
                <input type="checkbox" name="remember">
            </div>
            <button id="createAccount" type="button">Maak account</button>
            <p>Heb je al een account? <span><a href="{{ route('loginpage') }}">Ga naar Login</a></span></p>
        </form>
        <div id="trademark">
            <img src="{{ asset('icons/purmerendLogo.svg') }}" alt="purmerend" id="purmerend">
            <img src="{{ asset('images/ETC logo zwart.png') }}" alt="techCampus" id="techCampus">
        </div>
    </div>
</body>

</html>