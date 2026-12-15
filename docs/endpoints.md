# API endpoints

Routes staan in `campus-overzichts-tool/routes/api.php` (prefix `/api`) en geven JSON terug.
Stuur altijd `Accept: application/json` mee.
`PUT` werkt hetzelfde als `PATCH`: je hoeft alleen de velden te sturen die je wilt wijzigen.
Bij succes: `200` bij ophalen of wijzigen, `201` bij aanmaken, `204` zonder inhoud bij verwijderen.

De `/api`-endpoints vragen nu geen login.

## Login

| Methode | URL | Doel |
|---|---|---|
| POST | `/login` | inloggen |

Deze route staat in `routes/web.php`, dus zonder prefix `/api` en met een CSRF-token (header `X-CSRF-TOKEN`).

Body: `email` (verplicht), `password` (verplicht), `remember` (optioneel, `true` om ingelogd te blijven).

Bij succes: `200` met `redirect`, de URL van het dashboard.

Fouten: `419` CSRF-token ontbreekt of klopt niet, `422` validatie mislukt of verkeerde gegevens.

## Users

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/users` | alle users |
| GET | `/api/users/{id}` | één user |
| POST | `/api/users` | nieuwe user (rol is altijd `pending`) |
| PATCH | `/api/users/{id}` | user wijzigen / goedkeuren |
| DELETE | `/api/users/{id}` | user verwijderen |

Body voor POST: `first_name`, `last_name`, `email` (uniek), `password` (minimaal 8 tekens), allemaal verplicht.
Body voor PATCH: dezelfde velden (optioneel) en `role` (`pending`, `municipality`, `admin`).

POST geeft niet de user terug, maar `redirect`: de URL van de loginpagina.
Bij verwijderen van een user worden ook de claims van die user verwijderd.

Fouten: `404` bestaat niet, `422` validatie mislukt.

## Assignments

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/assignments` | lijst (gepagineerd, standaard 25 per pagina) |
| GET | `/api/assignments/{id}` | één assignment met client, contactpersoon, tags en claim |
| POST | `/api/assignments` | nieuwe assignment |
| PATCH | `/api/assignments/{id}` | assignment wijzigen (status, priority, tags, ...) |
| DELETE | `/api/assignments/{id}` | assignment verwijderen |

Query-parameters voor `GET /api/assignments`: `status`, `priority`, `client_id`, `tag` (tag-id),
`search` (zoekt in titel en omschrijving), `sort` (`title`, `posted_at`, `priority`, `scraped_at`),
`direction` (`asc`/`desc`), `per_page` (max 100), `page`.

Body voor POST/PATCH: `title` (verplicht bij POST), `description`, `source_url` (uniek), `client_id`,
`contact_person_id`, `status` (`new`, `in_review`, `accepted`, `rejected`, `assigned`),
`priority` (`high`, `medium`, `low`), `posted_at`, `tags` (array met tag-id's, vervangt de huidige tags).

Fouten: `404` bestaat niet, `422` validatie mislukt.

## Assignment claims

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/assignment-claims` | lijst (gepagineerd), filters: `status`, `user_id`, `contractor_id`, `per_page` |
| GET | `/api/assignment-claims/{id}` | één claim met assignment, user en contractor |
| POST | `/api/assignment-claims` | assignment claimen |
| PATCH | `/api/assignment-claims/{id}` | claim wijzigen / toewijzen aan contractor |
| DELETE | `/api/assignment-claims/{id}` | claim intrekken |

Body voor POST: `assignment_id` (verplicht, max één claim per assignment), `user_id` (verplicht),
`contractor_id`, `status` (`claimed`, `assigned`, `completed`; standaard `claimed`).
Body voor PATCH: `user_id`, `contractor_id`, `status`.

Regels:
- `status: assigned` kan alleen met een `contractor_id`; `assigned_at` wordt dan automatisch gezet.
- Bij `assigned` of `completed` wordt de status van de assignment ook `assigned`.
- Bij verwijderen van de claim gaat een `assigned` assignment terug naar `accepted`.

Fouten: `404` bestaat niet, `422` validatie mislukt (o.a. assignment al geclaimd).

## Assignment tags

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/assignments/{id}/tags` | alle tags van een assignment |
| POST | `/api/assignments/{id}/tags` | tag(s) koppelen aan een assignment |
| DELETE | `/api/assignments/{id}/tags/{tag_id}` | tag ontkoppelen |

Body voor POST: `tag_id` (één tag) of `tags` (array met tag-id's). Bestaande tags blijven staan,
dubbele koppelingen worden genegeerd. Wil je alle tags in één keer vervangen, gebruik dan
`tags` bij `PATCH /api/assignments/{id}`.

Fouten: `404` assignment/tag bestaat niet of tag is niet gekoppeld, `422` validatie mislukt.

## Favorieten

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/users/{id}/favorites` | favoriete assignments van een user |
| POST | `/api/users/{id}/favorites` | assignment als favoriet markeren |
| DELETE | `/api/users/{id}/favorites/{assignment_id}` | favoriet verwijderen |

Body voor POST: `assignment_id` (verplicht). Geeft `201` bij een nieuwe favoriet en `200` als hij al
favoriet was; in beide gevallen krijg je de bijgewerkte lijst terug.

Fouten: `404` user/assignment bestaat niet of is geen favoriet, `422` validatie mislukt.

## Tags

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/tags` | alle tags (op naam gesorteerd) |
| GET | `/api/tags/{id}` | één tag |
| POST | `/api/tags` | tag aanmaken |
| PATCH | `/api/tags/{id}` | tag wijzigen |
| DELETE | `/api/tags/{id}` | tag verwijderen (wordt ook losgekoppeld van assignments, clients en contractors) |

Body voor POST/PATCH: `name` (verplicht, uniek, max 50 tekens).

Fouten: `404` bestaat niet, `422` validatie mislukt.

## Keywords

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/keywords` | alle keywords (alfabetisch) |
| GET | `/api/keywords/{id}` | één keyword |
| POST | `/api/keywords` | keyword aanmaken |
| PATCH | `/api/keywords/{id}` | keyword wijzigen |
| DELETE | `/api/keywords/{id}` | keyword verwijderen |

Body voor POST/PATCH: `word` (verplicht, uniek, max 50 tekens).

Fouten: `404` bestaat niet, `422` validatie mislukt.

## Sources

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/sources` | alle sources (op naam gesorteerd) |
| GET | `/api/sources/{id}` | één source |
| POST | `/api/sources` | source aanmaken |
| PATCH | `/api/sources/{id}` | source wijzigen of (de)activeren |
| DELETE | `/api/sources/{id}` | source verwijderen |

Query-parameter voor `GET /api/sources`: `active` (`1` of `0`).

Body voor POST/PATCH: `name` (verplicht bij POST, max 100 tekens), `url` (verplicht bij POST,
geldige URL, uniek, max 500 tekens), `active` (boolean, standaard `true`).

Fouten: `404` bestaat niet, `422` validatie mislukt.

## Login

| Methode | URL | Doel |
|---|---|---|
| POST | `/api/client-tags` | tag koppelen aan een client |

Body: `client_id` (verplicht), `tag_id` (verplicht). Beide moeten bestaan.
Bestaande tags blijven staan, dubbele koppelingen worden genegeerd.
Er is nog geen endpoint om deze tags op te halen of te ontkoppelen.

Bij succes: `201` met `client_id` en `tag_id`.

Fouten: `422` validatie mislukt (client of tag bestaat niet).

## Contractors

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/contractors` | alle contractors |
| GET | `/api/contractors/{id}` | één contractor |
| POST | `/api/contractors` | nieuwe contractor |
| PATCH | `/api/contractors/{id}` | contractor wijzigen |
| DELETE | `/api/contractors/{id}` | contractor verwijderen |

Body voor POST/PATCH: `name` (verplicht bij POST, max 150), `description`, `website` (max 255),
`email` (uniek, max 255), `phone` (uniek, max 30), `address` (max 255), `city` (max 100).

Bij verwijderen van een contractor worden ook de contactpersonen verwijderd.
De claims blijven bestaan, maar hun `contractor_id` wordt leeg.

Fouten: `404` bestaat niet, `422` validatie mislukt.

## Contractor tags

| Methode | URL | Doel |
|---|---|---|
| POST | `/api/contractor-tags` | tag koppelen aan een contractor |

Body: `contractor_id` (verplicht), `tag_id` (verplicht). Beide moeten bestaan.
Bestaande tags blijven staan, dubbele koppelingen worden genegeerd.
Er is nog geen endpoint om deze tags op te halen of te ontkoppelen.

Bij succes: `201` met `contractor_id` en `tag_id`.

Fouten: `422` validatie mislukt (contractor of tag bestaat niet).

## Contact persons

| Methode | URL | Doel |
|---|---|---|
| GET | `/api/contact-persons` | alle contactpersonen |
| GET | `/api/contact-persons/{id}` | één contactpersoon |
| POST | `/api/contact-persons` | nieuwe contactpersoon |
| PATCH | `/api/contact-persons/{id}` | contactpersoon wijzigen |
| DELETE | `/api/contact-persons/{id}` | contactpersoon verwijderen |

Body voor POST/PATCH: `first_name` en `last_name` (verplicht bij POST, max 100), `job_title` (max 100),
`email` (uniek, max 255), `phone` (uniek, max 30), `client_id`, `contractor_id`.

Regels:
- Een contactpersoon hoort bij precies één client of één contractor, nooit bij allebei.
- Wil je wisselen met PATCH, maak dan de oude koppeling leeg. Bijvoorbeeld: `client_id: null` en `contractor_id: 3`.
- Bij verwijderen blijven de assignments bestaan, maar hun `contact_person_id` wordt leeg.

Fouten: `404` bestaat niet, `422` validatie mislukt.

### Pagina's voor contactpersonen

Deze pagina's staan in `routes/web.php` (voor `municipality` en `admin`) en gebruiken de endpoints hierboven.

| URL | Bestanden | Doel |
|---|---|---|
| `/contact-persons` | `contactpersons.blade.php`, `js/lib/contactpersons.js` | overzicht: contactpersoon kiezen, artikel erop slepen of ontkoppelen, contactpersoon verwijderen |
| `/contact-persons/create` | `contactpersoncreate.blade.php`, `js/lib/contactpersoncreate.js` | contactpersoon aanmaken en koppelen aan een client of contractor |

Beide pagina's gebruiken `css/contactpersons.css`. Een artikel koppelen of ontkoppelen doet een
`PATCH /api/assignments/{id}` met `contact_person_id`. Op het dashboard staat de contactpersoon onder het artikel.

## Nog te doen

Client, ClientTag, ContactPerson, Contractor, ContractorTag.
