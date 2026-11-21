# PechPal

Webapp voor pechverhelping (schoolopdracht Backend). Klanten kopen per voertuig een lidmaatschap en roepen een pechverhelper op; pechverhelpers nemen oproepen aan en sluiten dossiers af; de firma volgt klanten, facturen en winstgevendheid op.

- **Stack:** PHP 8.2+ (PDO), MySQL 8 / MariaDB, HTML + CSS + vanilla JavaScript (AJAX via `fetch`)
- **Ontwerp:** [Figma – pagina DesignApp](https://www.figma.com/design/eIuguQJw4gOTPERJcKG4p0/BackendGroepwerk) (schermen K01–K11, P01–P06, A01–A05)
- **Stappenplan:** [Stappenplan PechPal – PHP + MySQL](https://claude.ai/artifact/AZiny83pve5Yf7V3pg26Ph)

## Installeren (XAMPP)

1. Clone de repo in `C:\xampp\htdocs` (of `/Applications/XAMPP/htdocs`):
   ```
   git clone https://github.com/<eigenaar>/pechpal.git
   ```
2. Maak in phpMyAdmin een database `pechpal` (collatie `utf8mb4_unicode_ci`) en importeer `database/schema.sql`.
3. Kopieer `src/config.example.php` naar `src/config.php` en vul je databasegegevens in.
4. Demo-data laden (optioneel): `php database/seed.php` (XAMPP: `C:\xampp\php\php.exe database\seed.php`).
5. Open <http://localhost/pechpal/public>.

Zonder XAMPP kan ook: `php -S localhost:8000 -t public` en zet `base_url` in `src/config.php` op `''`.

## Demo-accounts (na `seed.php`)

Wachtwoord voor allemaal: `Pechpal123!`

| Rol | E-mail |
| --- | --- |
| Admin | admin@pechpal.be |
| Medewerker | medewerker@pechpal.be |
| Pechverhelper | tom@pechpal.be, lotte@pechpal.be |
| Klant | sarah@mail.be (2 voertuigen, 1 met lidmaatschap), jan@mail.be |

## Mappen

```
public/            enkel deze map is bereikbaar via de browser
  index.php        K01 inloggen        register.php   K02 registreren
  klant/           klantschermen (K03–K11)
  pech/            pechverhelperschermen (P01–P06)
  admin/           firmaschermen (A01–A05)
  api/             JSON-endpoints voor AJAX
  assets/          css en js
  uploads/         foto's en handtekeningen (niet in Git)
src/
  bootstrap.php    include bovenaan elke pagina
  config.php       jouw lokale instellingen (niet in Git!)
  db.php           PDO-verbinding
  helpers.php      e(), url(), redirect(), json(), csrf, euro(), tariffs()
  auth.php         login, require_role(), current_customer_id(), current_mechanic_id()
  services/        Membership.php (lidmaatschap, prijs, teller), Calls.php (oproep plaatsen, aannemen, annuleren)
templates/         header, footer, tabbar
database/          schema.sql, seed.php
```

## Wat werkt al

- [x] Registreren als klant, inloggen, uitloggen, doorsturen per rol
- [x] Rolcontrole (`require_role`) en CSRF-bescherming
- [x] Klant Home met voertuigen, lidmaatschap en teller
- [x] Pechverhelper: lijst met open oproepen die elke 5 s ververst
- [x] Admin dashboard: klanten, gemiddeld aantal oproepen, winst, beste/slechtste pechverhelper, openstaande facturen
- [x] Services: lidmaatschapsprijs (15 % korting extra voertuig), oproep plaatsen (alle regels), atomair aannemen, annuleren

## Nog te doen (zie stappenplan)

- [ ] Klant: voertuig toevoegen (K04), lidmaatschap kopen (K05), oproep plaatsen + 4e-oproepwaarschuwing (K06–K07), live volgen (K08), mijn oproepen (K09), voertuigen (K10), profiel (K11)
- [ ] Pechverhelper: details + aannemen (P02), onderweg + locatie (P03), teruggeven (P04), dossier afsluiten met foto en handtekening (P05), profiel (P06)
- [ ] Admin: gebruikers (A02, A05), pechverhelper aanmaken (A03), facturen (A04)
- [ ] Testscenario's uit stap 9 van het stappenplan

## Samenwerken

1. Haal eerst de laatste versie: `git checkout main && git pull`
2. Maak een branch per feature: `git checkout -b feature/oproep-plaatsen`
3. Commit klein en vaak, met een duidelijke boodschap: `git commit -m "Oproep plaatsen: controle open oproep per voertuig"`
4. Push en open een **pull request** naar `main`; één groepslid reviewt en merget.
5. Wijzig je de database? Pas `database/schema.sql` aan en meld het in de pull request.

Regels: nooit wachtwoorden of `src/config.php` committen, altijd prepared statements, alle uitvoer via `e()`.
