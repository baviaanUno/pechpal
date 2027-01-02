# PechPal

Webapp voor pechverhelping (schoolopdracht Backend)

**Online:** https://pechpal-production.up.railway.app

## Team

| Voornaam | GitHub |
| --- | --- |
| Lars Bouvier | [@baviaanUno](https://github.com/baviaanUno) |
| Rens Lettanie | [@RensStudentThomas](https://github.com/RensStudentThomas) |
| Gitte Van de Velde | [@vdvgitte](https://github.com/vdvgitte) |
| Warre Gantois | [@warregantois](https://github.com/warregantois) |

## Installeren (XAMPP)

1. Clone de repo in `htdocs`, zodat het project in `htdocs/pechpal` staat.
2. Installeer [Composer](https://getcomposer.org/download/) en voer in de projectmap uit:
   ```
   composer dump-autoload
   ```
   Dat maakt `vendor/autoload.php`, de autoloader voor alle klassen (PSR-4, zie `composer.json`).
   De map `vendor/` staat niet op GitHub: iedereen maakt ze zelf met dit commando.
3. Kopieer `config.example.php` naar `config.php` en vul je databasegegevens in.
4. Maak in phpMyAdmin een database `pechpal` en importeer `database/schema.sql`.
5. Voer vanuit de projectmap het seed-script uit:
   - Windows: `C:\xampp\php\php.exe database\seed.php`
   - Mac: `/Applications/XAMPP/xamppfiles/bin/php database/seed.php`
6. Open http://localhost/pechpal/

## Online zetten (Railway)

De app draait op [Railway](https://railway.com) (gratis Free plan) met de `Dockerfile` in deze repo.
De Dockerfile voert zelf `composer dump-autoload --optimize` uit.
Elke push naar `main` wordt automatisch online gezet.

1. Railway-project met twee diensten: de app (deze GitHub-repo) en een **MySQL**-database.
2. Variabelen van de app:
   ```
   MYSQLHOST=${{MySQL.MYSQLHOST}}
   MYSQLPORT=${{MySQL.MYSQLPORT}}
   MYSQLDATABASE=${{MySQL.MYSQLDATABASE}}
   MYSQLUSER=${{MySQL.MYSQLUSER}}
   MYSQLPASSWORD=${{MySQL.MYSQLPASSWORD}}
   PORT=8080
   ```
3. Bij de eerste start maakt `database/install.php` de tabellen en de demo-data aan.
   Daarna verandert het script niets meer, zodat de online data bewaard blijft.
4. **Let op:** foto's en handtekeningen van afgesloten oproepen staan in de map `uploads/` van de container.
   Railway maakt bij elke deploy een nieuwe container, dus die bestanden verdwijnen dan (de database blijft wel).
   Wil je ze bewaren, koppel dan een Railway **Volume** aan `/var/www/html/uploads`.


## Mappen

| Map | Inhoud |
| --- | --- |
| `customer/` | pagina's van de klant |
| `mechanic/` | pagina's van de pechverhelper |
| `admin/` | pagina's van de medewerker en de admin |
| `api/` | JSON voor de AJAX-functies (fetch) |
| `classes/PechPal/` | de klassen (OOP), automatisch geladen door Composer |
| `templates/` | stukken HTML die op meerdere pagina's terugkomen |
| `assets/` | CSS en JavaScript |
| `database/` | `schema.sql`, demo-data en het installatiescript |

Alle bestanden, klassen, functies en variabelen hebben een Engelse naam. De teksten voor de gebruiker zijn Nederlands. De afspraken staan in `AGENTS.md`.

## Demo-accounts

Wachtwoord voor allemaal: `Pechpal123!`

| Rol | E-mail |
| --- | --- |
| Admin | admin@pechpal.be |
| Medewerker | medewerker@pechpal.be |
| Pechverhelper | tom@pechpal.be, lotte@pechpal.be |
| Klant | sarah@mail.be (Golf met lidmaatschap, motor zonder), jan@mail.be (Peugeot met lidmaatschap) |
