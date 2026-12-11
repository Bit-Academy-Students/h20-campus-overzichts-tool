<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tech Campus - Login</title>
    @vite([
    'resources/css/loginpage.css',
    'resources/js/lib/loginpage.js',
    ])
</head>

<body>
    <div id="info">
        <div id="filter">
            <div id="titlehead">
                <h1>Welkom Terug!</h1>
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
        <h1>Log in</h1>
        <form method="POST" action="/login" id="form">
            @csrf
            <div id="emailAlign">
                <div class="vertAlign">
                    <label for="email" autocomplete="true">E-Mail:</label>
                    <input type="email" name="email" id="email">
                    <p class="errorMessage" id="emailMessage" style="display: none;"></p>
                </div>
                <div class="vertAlign">
                    <label for="password">Wachtwoord:</label>
                    <input type="password" name="password" id="password">
                    <p class="errorMessage" id="passwordMessage" style="display: none;"></p>
                </div>
            </div>
            <div>
                <label for="remember">Herinner mij:</label>
                <input type="checkbox" name="remember">
            </div>
            <button id="loginToAccount" type="button">Login</button>
            <p>Heb je nog geen account? <span><a href="{{ route('signup') }}">Ga naar Signup</a></span></p>
        </form>
        <div id="trademark">
            <img src="{{ asset('icons/purmerendLogo.svg') }}" alt="purmerend" id="purmerend">
            <img src="{{ asset('images/ETC logo zwart.png') }}" alt="techCampus" id="techCampus">
        </div>
    </div>
</body>

</html>