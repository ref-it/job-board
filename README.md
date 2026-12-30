# Jobs

## Branding

Oben links wird `APP_NAME` als Text angezeigt. Für ein Logo legst du `logo.svg` (große
Bildschirme) und `logo-small.svg` (kleine Bildschirme) in `public/` ab. Fehlt eine der
beiden Dateien, wird der Name angezeigt. Das Logo erscheint im hellen und im dunklen
Modus, sollte also auf beiden Hintergründen lesbar sein.

Favicons (`favicon.ico`, `favicon.png`, `favicon.svg`, `apple-touch-icon.png`) und ein
Vorschaubild für soziale Netzwerke (`og-image.jpg`) werden ebenfalls aus `public/`
eingebunden, sofern vorhanden. Alle diese Dateien sind instanzspezifisch und per
`.gitignore` vom Repository ausgeschlossen.

## Seitentexte

Startseite, Impressum, Datenschutzerklärung und Erklärung zur Barrierefreiheit sind nach der
Installation leer. Administrator:innen tragen die Texte im Verwaltungsbereich ein (`/admin/info/start`
und `/admin/info/legal`). Impressum und Datenschutzerklärung sollten vor der Veröffentlichung stehen.

Alternativ übernimmt `php artisan migrate` beim ersten Mal Texte aus `database/data/texts/`, benannt
nach Seite und Sprache: `start`, `imprint`, `privacy` oder `accessibility`, dazu `.de.html` oder
`.en.html`. Spätere Änderungen an den Dateien haben keine Wirkung. Auch sie sind instanzspezifisch
und per `.gitignore` ausgeschlossen.

## Nutzergruppen

Es gibt zwei getrennte Nutzergruppen mit eigenen Tabellen und Guards:

| Gruppe | Tabelle | Guard | Anmeldung |
|---|---|---|---|
| Administrator:innen | `admins` | `admin` | OpenID Connect über `/admin/login` |
| Organisationen/Unternehmen | `organizations` | `web` | lokales Konto (E-Mail und Passwort), Registrierung über `/register` |

Der Verwaltungsbereich unter `/admin` ist nur für Administrator:innen zugänglich. Job-Angebote
können nur Organisationen mit bestätigter E-Mail-Adresse einreichen.

Administrator:in wird, wer beim OpenID-Connect-Provider Mitglied einer der Gruppen aus
`OIDC_ADMIN_GROUPS` ist (Claim `groups`). Ist die Variable leer, kann sich niemand anmelden; mit
`*` wird jede Person zugelassen, die der Provider authentifiziert. Die Gruppen werden bei jeder
Anmeldung neu geprüft. Endet die Sitzung beim Provider, meldet er das über
`/auth/backchannel-logout` (Back-Channel Logout), und die Sitzung in der Jobbörse endet ebenfalls.

## Betrieb

Außerhalb von `APP_ENV=local` beantwortet die Anwendung nur Anfragen an den Host aus `APP_URL`,
alle anderen mit dem Status 400 – auch Health-Checks auf `/up`. Sonst ließen sich Links in E-Mails,
etwa zum Zurücksetzen des Passworts, auf fremde Hosts umlenken. `APP_URL` muss deshalb stimmen.

### Orte für Karte und Umkreissuche

Die Orte stammen von [GeoNames](https://www.geonames.org/) (CC BY 4.0) und liegen in der eigenen
Datenbank, Suchbegriffe gehen also an keinen fremden Dienst. Nach dem ersten Deployment einmal laden:

```bash
php artisan places:import
php artisan jobs:locate    # bestehende Job-Angebote ohne Position nachtragen
```

Der Import ersetzt die vorhandenen Orte und kann gelegentlich wiederholt werden. Die Länder stehen in
`MAP_PLACES_COUNTRIES`; dazu kommen weltweit alle Städte ab 15.000 Einwohnern. Gefunden werden Orte
und Postleitzahlen, keine Straßen. Ohne Import haben Angebote keine Karte, und die Umkreissuche
sucht nur nach dem Namen.

## Datenbank

Die Anwendung unterstützt **MariaDB** und **PostgreSQL**. Die Auswahl erfolgt über
`DB_CONNECTION` (`mariadb` bzw. `pgsql`) in der `.env`, siehe `.env.example`.

Migrationen und Abfragen müssen auf beiden Datenbanken laufen: kein Raw-SQL mit
datenbankspezifischer Syntax, Booleans mit `true`/`false` statt `1`/`0` vergleichen
und für Textsuche ohne Groß-/Kleinschreibung `whereLike()` statt `LIKE` verwenden.

## Tests

Die Tests nutzen [Pest](https://pestphp.com) und laufen standardmäßig gegen SQLite in-memory:

```bash
./vendor/bin/pest
```

Gegen eine echte Datenbank (Achtung: die Test-DB wird bei jedem Lauf geleert):

```bash
DB_CONNECTION=pgsql   DB_PORT=5432 DB_DATABASE=jobs_test ./vendor/bin/pest
DB_CONNECTION=mariadb DB_PORT=3306 DB_DATABASE=jobs_test ./vendor/bin/pest
```

Benutzername und Passwort kommen aus der `.env` oder lassen sich ebenso über
`DB_USERNAME`/`DB_PASSWORD` setzen.

## Lizenz

© 2026 Marc Schlagenhauf

Lizenziert unter der [EUPL 1.2](LICENSE) (European Union Public Licence). Abhängigkeiten stehen
unter ihren eigenen Lizenzen; Flux Pro ist proprietär und erfordert eine eigene Lizenz.
