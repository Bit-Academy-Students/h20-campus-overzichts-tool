<nav id="navbody">
    <div id="trademark">
        <img id="navlogo" src="{{ asset('images/ETC logo zwart.png') }}" alt="trademark">
        <h3 id="navTitle">Dashboard</h3>
    </div>
    <div id="buttondiv">
        <a class="navbutton" href="{{ route('dashboard') }}">Dashboard</a>
        <a class="navbutton" href="{{ route('waterlandmap') }}">Map</a>
        <div id="dropDown">
            <a class="navbutton" id="accountBtn">Account</a>
            <div id="dropDownContent">
                @auth
                    @if (auth()->user()->role === 'admin')
                        <a class="navbutton" href="{{ route('adminpanel') }}">Admin Panel</a>
                    @endif
                @endauth
                <a class="navbutton hidden" id="settingBtn" style="display: none;">Settings</a>
                <a class="navbutton hidden" id="logoutBtn" style="display: none;" href="{{ route('loginpage') }}">Logout</a>
            </div>
        </div>
    </div>
</nav>
<div id="displacement" aria-hidden="true"></div>