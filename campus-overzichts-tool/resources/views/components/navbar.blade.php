<nav id="navbody">
    <div id="trademark">
        <img id="navlogo" src="{{ asset('images/ETC logo wit.png') }}" data-white-logo="{{ asset('images/ETC logo wit.png') }}" data-black-logo="{{ asset('images/ETC logo zwart.png') }}" alt="ETC logo">
        <h3 id="navTitle">Dashboard</h3>
    </div>
    <div id="buttondiv">
        <a class="navbutton" href="{{ route('dashboard') }}">Overzicht</a>
        <a class="navbutton" href="{{ route('articles.create') }}">Maken</a>
        <a class="navbutton" href="{{ route('waterlandmap') }}">Kaart</a>
        <a class="navbutton" href="{{ route('contactpersons') }}">Contacten</a>
        <div id="dropDown">
            <a class="navbutton" id="accountBtn">Account</a>
            <div id="dropDownContent">
                @auth
                    @if (auth()->user()->role === 'admin')
                        <a class="navbutton" href="{{ route('adminpanel') }}">Beheer</a>
                    @endif
                @endauth
                <button class="navbutton" id="settingBtn" type="button">Instellingen</button>
                <a class="navbutton hidden" id="logoutBtn" style="display: none;" href="{{ route('loginpage') }}">Uitloggen</a>
            </div>
        </div>
    </div>
</nav>
<div id="displacement" aria-hidden="true"></div>
<meta name="csrf-token" content="{{ csrf_token() }}">
<div id="settingsOverlay" class="settings-overlay" aria-hidden="true">
    <section class="settings-panel" role="dialog" aria-modal="true" aria-labelledby="settingsTitle">
        <button id="settingsClose" class="settings-close" type="button" aria-label="Instellingen sluiten">&times;</button>
        <h2 id="settingsTitle">Instellingen</h2>
        <label class="settings-toggle" for="darkModeToggle">
            <span>Donkere modus</span>
            <input id="darkModeToggle" type="checkbox">
        </label>
        <form id="settingsForm">
            <label for="settingsFirstName">Voornaam</label>
            <input id="settingsFirstName" name="first_name" type="text" maxlength="100" value="{{ auth()->user()->first_name }}" required>
            <label for="settingsLastName">Achternaam</label>
            <input id="settingsLastName" name="last_name" type="text" maxlength="100" value="{{ auth()->user()->last_name }}" required>
            <label for="settingsEmail">E-mailadres</label>
            <input id="settingsEmail" name="email" type="email" maxlength="255" value="{{ auth()->user()->email }}" required>
            <p id="settingsMessage" class="settings-message" role="status" aria-live="polite"></p>
            <button type="submit" class="settings-save">Instellingen opslaan</button>
        </form>
    </section>
</div>
