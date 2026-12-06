# PechPal

Webapp voor pechverhelping (schoolopdracht Backend)

## Installeren (XAMPP)

1. Clone de repo in `htdocs`, zodat het project in `htdocs/pechpal` staat.
2. Kopieer `config.example.php` naar `config.php` en vul je databasegegevens in.
3. Maak in phpMyAdmin een database `pechpal` en importeer `database/schema.sql`.
4. Voer vanuit de projectmap het seed-script uit:
   - Windows: `C:\xampp\php\php.exe database\seed.php`
   - Mac: `/Applications/XAMPP/xamppfiles/bin/php database/seed.php`
5. Open http://localhost/pechpal/

## Demo-accounts

Wachtwoord voor allemaal: `Pechpal123!`

| Rol | E-mail |
| --- | --- |
| Admin | admin@pechpal.be |
| Medewerker | medewerker@pechpal.be |
| Pechverhelper | tom@pechpal.be, lotte@pechpal.be |
| Klant | sarah@mail.be (Golf met lidmaatschap, motor zonder), jan@mail.be (Peugeot met lidmaatschap) |
