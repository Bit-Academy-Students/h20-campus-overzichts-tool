# Campus Overzichts Tool

Een webapp voor de Tech Campus om opdrachten te beheren en te koppelen aan bedrijven en contactpersonen.

Gebouwd met Laravel, Blade, JavaScript en Vite.

## Benodigdheden

- PHP 8.4.1 of hoger, met de SQLite-extensie (`pdo_sqlite`)
- Composer
- Node.js 22.18+, 24.11+ of 26+, en pnpm

## Installatie

1. Clone de repository en ga naar de map van de app:

   ```bash
   git clone git@github.com:Bit-Academy-Students/h20-campus-overzichts-tool.git
   cd h20-campus-overzichts-tool/campus-overzichts-tool
   ```

2. Installeer de packages:

   ```bash
   composer install
   pnpm install
   ```

3. Maak je `.env`-bestand aan:

   ```bash
   cp .env.example .env
   ```

4. Maak de sleutel en de database met testdata aan:

   ```bash
   touch database/database.sqlite
   php artisan key:generate
   php artisan migrate --seed
   ```

5. Start de app:

   ```bash
   composer dev
   ```

Open <http://localhost:8000> en log in met `admin@example.com` en wachtwoord `password`.

### Liever MySQL?

Maak een lege database aan, zet in `.env` de MySQL-regels aan in plaats van `DB_CONNECTION=sqlite` en vul je eigen gegevens in. Voer daarna `php artisan migrate --seed` uit.

## Tests

Laat `composer dev` draaien en voer in een tweede terminal uit:

```bash
php artisan test
```

## Documentatie

- [API-endpoints](docs/endpoints.md)
- [Databaseschema](docs/Database/Campus%20Database%20Schema.md)
- [Definition of Done](docs/definition-of-done.md)
