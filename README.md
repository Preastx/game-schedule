# Game Schedule

Aplikacja webowa do prowadzenia terminarza ligi, napisana w czystym PHP (bez frameworka).
Gracze zapisują się do drużyn, kapitanowie zarządzają składem i umawiają mecze,
a administrator ligi zatwierdza drużyny i pilnuje terminarza.

![Terminarz](docs/zrzuty/03-terminarz.png)

## Technologie

| Obszar | Technologia |
| --- | --- |
| Backend | PHP 8.1+, sesje, PDO |
| Baza danych | MySQL / MariaDB |
| Wygląd | HTML, CSS, Bootstrap 5 |
| Kalendarz | FullCalendar 6 |
| E-maile | PHPMailer (SMTP, np. Mailtrap) |

## Instalacja (XAMPP)

1. Skopiuj folder `game-schedule` do `C:\xampp\htdocs\`.
2. Uruchom Apache i MySQL w panelu XAMPP.
3. W phpMyAdmin (zakładka *Import*, bez zaznaczania bazy) zaimportuj kolejno:
   - `database/schema.sql` – tworzy bazę `game_schedule` i tabele,
   - `database/seed.sql` – dodaje dane testowe.
4. Skopiuj `config/config.example.php` jako `config/config.php` i w razie potrzeby zmień dane bazy.
5. (Opcjonalnie) W folderze projektu uruchom `composer install`, żeby zainstalować PHPMailer.
6. Otwórz w przeglądarce: <http://localhost/game-schedule/public/>

Ponowny import obu plików SQL przywraca dane testowe do stanu początkowego.

## E-maile

Domyślnie (`'enabled' => false` w `config.php`) e-maile nie są wysyłane, tylko zapisywane
w pliku `storage/mail.log`. Żeby wysyłać je naprawdę (np. do skrzynki testowej Mailtrap):

1. Uruchom `composer install`.
2. W `config/config.php` ustaw `'enabled' => true` oraz dane SMTP z Mailtrap.

## Konta testowe

| Rola | E-mail | Hasło |
| --- | --- | --- |
| Administrator ligi | admin@gs.local | Admin123! |
| Kapitan (Orły) | kapitan1@gs.local | Haslo123! |
| Kapitan (Wilki) | kapitan2@gs.local | Haslo123! |
| Kapitan drużyny czekającej na zatwierdzenie (Rekiny) | kapitan3@gs.local | Haslo123! |
| Gracze (Orły) | gracz1@gs.local … gracz5@gs.local | Haslo123! |
| Gracze (Wilki) | gracz6@gs.local … gracz8@gs.local | Haslo123! |
| Kandydat czekający na przyjęcie (Orły) | kandydat1@gs.local | Haslo123! |

## Role i funkcje

**Użytkownik niezalogowany**
- Rejestracja: dołączenie do zatwierdzonej drużyny (jako kandydat) albo założenie nowej drużyny jako kapitan.

**Gracz**
- Logowanie dopiero po przyjęciu do drużyny – wcześniej komunikat, dlaczego nie można się zalogować.
- Wylogowanie i edycja własnych danych (zmiana e-maila lub hasła wymaga obecnego hasła).
- Podgląd drużyny: skład podstawowy i rezerwowi.
- Terminarz w kalendarzu, szczegóły meczu, potwierdzanie i odrzucanie obecności.

**Kapitan drużyny** (też gra – jest w składzie podstawowym lub rezerwowym)
- Wszystko, co gracz.
- Powiadomienie e-mail o nowym kandydacie, przyjęcie go jako podstawowego lub rezerwowego albo odrzucenie
  (odrzucenie usuwa konto).
- Zmiana statusu graczy (maksymalnie 5 w składzie podstawowym), usuwanie graczy, zmiana nazwy drużyny.
- Dodawanie meczów swojej drużyny z wybranym przeciwnikiem.

**Administrator ligi** (konto tworzone w danych startowych)
- Zatwierdzanie i odrzucanie nowych drużyn (odrzucenie usuwa drużynę i konto kapitana).
- Terminarz, edycja meczów (drużyny, termin) i usuwanie meczów, które się jeszcze nie odbyły.

Wszystkie e-maile o odrzuceniu lub usunięciu konta wyraźnie informują, że wszystkie dane zostały usunięte.

## Reguły zaproszeń

- Po dodaniu meczu zaproszenia dostają wszyscy gracze podstawowi i rezerwowi obu drużyn (z kapitanami).
- **Gracz podstawowy** odpowiada do 48 godzin przed meczem (`league.starter_deadline_hours`).
- **Gracz rezerwowy** odpowiada do rozpoczęcia meczu, dopóki drużyna nie ma pełnej piątki.
- Drużyna może mieć najwyżej 5 potwierdzonych graczy na mecz (`league.max_starters`).
- Nowo przyjęty gracz dostaje zaproszenia na przyszłe mecze drużyny.
- Po edycji meczu przez administratora zaproszenia są tworzone od nowa, a gracze dostają e-mail.
- Po usunięciu meczu zaproszeni gracze dostają e-mail o odwołaniu.

## Bezpieczeństwo

- Zapytania SQL przez PDO z parametrami (ochrona przed SQL injection).
- Hasła hashowane funkcją `password_hash()`.
- Tekst wyświetlany przez `htmlspecialchars()` (funkcja `e()`), ochrona przed XSS.
- Token CSRF w każdym formularzu POST.
- Uprawnienia sprawdzane po stronie serwera na każdej stronie i przy każdej akcji;
  kapitan może zmieniać tylko swoją drużynę.
- Blokada po 5 nieudanych próbach logowania na jeden e-mail w ciągu 15 minut.
- Nowy identyfikator sesji po zalogowaniu, ciasteczko sesji `HttpOnly` i `SameSite`.
- Nagłówki `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`.
- Limit składu i potwierdzeń sprawdzany w transakcji z blokadą wiersza (dwie równoczesne zmiany go nie przekroczą).
- Szczegóły błędów widoczne tylko przy `'debug' => true`.

## Struktura

```
public/      strony otwierane w przeglądarce, CSS i JS
src/         logika: baza, logowanie, CSRF, e-maile, drużyny, mecze i zaproszenia
templates/   nagłówek i stopka stron
config/      konfiguracja (config.php nie trafia do repozytorium)
database/    schema.sql i seed.sql
docs/        zrzuty ekranu
storage/     mail.log z e-mailami, gdy wysyłka jest wyłączona
```

| Plik | Rola |
| --- | --- |
| `public/register.php`, `login.php`, `logout.php`, `profile.php` | konta użytkowników |
| `public/team.php` | drużyna gracza i panel kapitana |
| `public/admin_teams.php` | zatwierdzanie drużyn |
| `public/calendar.php`, `matches_json.php` | terminarz w kalendarzu |
| `public/match.php` | szczegóły meczu, odpowiedź na zaproszenie, usuwanie |
| `public/match_add.php`, `match_edit.php` | dodawanie i edycja meczu |
| `src/teams.php` | rejestracja, drużyny, skład |
| `src/matches.php` | mecze, zaproszenia i ich reguły |
| `src/auth.php` | logowanie i uprawnienia |
| `src/notifications.php`, `mailer.php` | treść i wysyłka e-maili |

## Zrzuty ekranu

| | |
| --- | --- |
| ![Mecz](docs/zrzuty/04-mecz.png) | ![Panel kapitana](docs/zrzuty/05-panel-kapitana.png) |
| ![Panel administratora](docs/zrzuty/08-panel-administratora.png) | ![Rejestracja](docs/zrzuty/02-rejestracja.png) |
