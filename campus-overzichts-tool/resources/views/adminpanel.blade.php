<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tech Campus - Admin Panel</title>
    @vite([
    'resources/css/adminpanel.css',
    'resources/js/lib/adminpanel.js',
    'resources/css/components/navbar.css',
    'resources/js/lib/navbar.js',
    ])
</head>

<body>
    <x-navbar />
    <div id="display">
        <div id="verticalDisplay">
            <div id="userManage">
                <div id="userBar">
                    <p id="userBarTitle">Gebruiker Beheer</p>
                    <button type="button" id="userBarSort">Pending</button>
                </div>
                <div id="userList">

                </div>
            </div>
            <div id="companyManage">
                <div id="userBar">
                    <p id="companyBarTitle">Bedrijf Beheer</p>
                    <button type="button" id="companyBarSort">...</button>
                </div>
                <div id="companyList">

                </div>
            </div>
        </div>
        <div id="articleManage">
            <div id="articleBar">
                <p id="articleBarTitle">Artikel Beheer</p>
                <input id="articleSearch" type="search" placeholder="Zoek op titel..." aria-label="Zoek artikelen op titel">
            </div>
            <div id="articleList"></div>
        </div>
    </div>
</body>

</html>
