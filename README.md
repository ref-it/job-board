# Jobs

## Installation

### Voraussetzungen

- PHP ab 8.4.1 mit den Erweiterungen `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `zip` sowie
  `pdo_mysql` (MariaDB) oder `pdo_pgsql` (PostgreSQL); `curl` wird empfohlen
- [Composer](https://getcomposer.org) 2
- Node.js 20.19+ oder ab 22.12, nur zum Bauen der Oberfläche
- MariaDB oder PostgreSQL mit einer leeren Datenbank
- eine Lizenz für [Flux Pro](https://fluxui.dev), ohne sie schlägt `composer install` fehl
- für den Verwaltungsbereich ein OpenID-Connect-Provider, z. B. Keycloak

### Produktivbetrieb

1. Code holen und die Zugangsdaten für Flux Pro hinterlegen. Sie landen in `auth.json`, die nicht
   ins Repository gehört:

   ```bash
   git clone https://github.com/ref-it/job-board.git
   cd job-board
   composer config http-basic.composer.fluxui.dev "E-MAIL" "LIZENZSCHLÜSSEL"
   ```

2. Abhängigkeiten installieren und die Oberfläche bauen:

   ```bash
   composer install --no-dev
   npm ci
   npm run build
   ```

3. Konfiguration anlegen:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Danach die `.env` anpassen, mindestens:

   | Variable | Wert |
   |---|---|
   | `APP_ENV`, `APP_DEBUG` | `production` und `false` |
   | `APP_URL` | die öffentliche Adresse mit `https://`, siehe [Betrieb](#betrieb) |
   | `DB_*` | Zugang zur Datenbank |
   | `MAIL_*` | Mailserver, dazu `MAIL_MAILER=smtp`. Mit der Vorgabe `log` werden keine E-Mails verschickt, und Organisationen können ihre Adresse nicht bestätigen |
   | `OIDC_*` | Zugang zum Provider und `OIDC_ADMIN_GROUPS`, siehe [Nutzergruppen](#nutzergruppen) |
   | `SESSION_SECURE_COOKIE` | `true`, damit Cookies nur über HTTPS gesendet werden |

   Beim OpenID-Connect-Provider `<APP_URL>/auth/callback` als Redirect-URI, `<APP_URL>` als
   Post-Logout-Redirect-URI und `<APP_URL>/auth/backchannel-logout` für den Back-Channel Logout
   eintragen. Alle weiteren Variablen sind in `.env.example` beschrieben.

4. Datenbank einrichten:

   ```bash
   php artisan migrate --force
   php artisan db:seed --class=CategorySeeder --force   # optional: übliche Kategorien
   php artisan db:seed --class=CourseSeeder --force     # optional: Studiengänge der TU Ilmenau
   php artisan places:import                            # Orte für Karte und Umkreissuche
   ```

   `db:seed` nicht ohne `--class` ausführen: Das legt Beispielorganisationen mit dem Passwort
   `password` an.

5. Den Webserver auf das Verzeichnis `public/` zeigen lassen, nicht auf das Projektverzeichnis.
   `storage/` und `bootstrap/cache/` müssen für PHP beschreibbar sein. Beispiele stehen in der
   [Laravel-Dokumentation](https://laravel.com/docs/deployment#server-configuration).

6. Den Scheduler als Cronjob einrichten. Er verschickt den Newsletter und löscht inaktive Konten
   nach Vorwarnung:

   ```cron
   * * * * * cd /pfad/zu/job-board && php artisan schedule:run >> /dev/null 2>&1
   ```

   Ein Queue-Worker ist nicht nötig.

7. Konfiguration, Routen und Views zwischenspeichern:

   ```bash
   php artisan optimize
   ```

   Nach jeder Änderung an der `.env` erneut ausführen, sonst wirkt sie nicht.

Zum Schluss die [Seitentexte](#seitentexte) eintragen und bei Bedarf ein Logo ablegen
([Branding](#branding)).

### Aktualisieren

Vorher die Datenbank und `storage/app/` (Logos der Organisationen) sichern.

```bash
php artisan down
git pull
composer install --no-dev
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan up
```

### Lokale Entwicklung

Zugangsdaten für Flux Pro wie oben hinterlegen, dann:

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

In der `.env` die Datenbank eintragen und `APP_URL=http://localhost:8000` setzen, danach:

```bash
php artisan migrate --seed
composer dev
```

`composer dev` startet Webserver, Log-Ausgabe und Vite, die Anwendung läuft unter
<http://localhost:8000>. Die Beispieldaten enthalten das Konto `test@example.com` mit dem Passwort
`password`. E-Mails landen in `storage/logs/laravel.log`. `composer check` führt Codestil, Rector,
PHPStan und Tests aus, `composer fix` behebt Meldungen von Rector und zum Codestil automatisch.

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
