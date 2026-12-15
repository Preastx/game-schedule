# Game Schedule

Aplikacja webowa do prowadzenia terminarza ligi, napisana w czystym PHP (bez frameworka).

## Wymagania

- PHP 8.1 lub nowszy z rozszerzeniem `pdo_mysql`
- MySQL lub MariaDB (np. z pakietu XAMPP)
- Composer – tylko do instalacji PHPMailer (opcjonalnie)

## Instalacja (XAMPP)

1. Skopiuj folder `game-schedule` do `C:\xampp\htdocs\`.
2. Uruchom Apache i MySQL w panelu XAMPP.
3. W phpMyAdmin (zakładka *Import*) zaimportuj kolejno:
   - `database/schema.sql` – tworzy bazę `game_schedule` i tabele,
   - `database/seed.sql` – dodaje dane testowe.
4. Skopiuj `config/config.example.php` jako `config/config.php` i w razie potrzeby zmień dane bazy.
5. (Opcjonalnie) W folderze projektu uruchom `composer install`, żeby zainstalować PHPMailer.
6. Otwórz w przeglądarce: <http://localhost/game-schedule/public/>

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
| Gracz (Orły) | gracz1@gs.local … gracz5@gs.local | Haslo123! |
| Gracz (Wilki) | gracz6@gs.local … gracz8@gs.local | Haslo123! |
| Kandydat czekający na przyjęcie (Orły) | kandydat1@gs.local | Haslo123! |

## Struktura

```
public/      strony otwierane w przeglądarce, CSS i JS
src/         logika: baza, logowanie, CSRF, e-maile, drużyny, mecze
templates/   nagłówek i stopka stron
config/      konfiguracja (config.php nie trafia do repozytorium)
database/    schema.sql i seed.sql
storage/     mail.log z e-mailami, gdy wysyłka jest wyłączona
```

## Zrobione funkcje

- Rejestracja: dołączenie do zatwierdzonej drużyny (kandydat) albo założenie nowej drużyny jako kapitan.
- Logowanie z blokadą i komunikatem dla kandydatów oraz kapitanów niezatwierdzonych drużyn, wylogowanie.
- Edycja własnych danych (zmiana e-maila lub hasła wymaga obecnego hasła).
- Administrator: zatwierdzanie i odrzucanie nowych drużyn, lista drużyn w lidze.
- Kapitan: przyjmowanie kandydatów jako podstawowych lub rezerwowych, odrzucanie, zmiana statusu
  (maksymalnie 5 podstawowych), usuwanie graczy, zmiana nazwy drużyny.
- Gracz: podgląd swojej drużyny (skład podstawowy i rezerwowi).
- Powiadomienia e-mail; przy odrzuceniu i usunięciu wyraźna informacja o usunięciu wszystkich danych.
- Terminarz w kalendarzu (FullCalendar), szczegóły meczu z listą zaproszonych.
- Kapitan dodaje mecz z wybranym przeciwnikiem; zaproszenia dostają podstawowi i rezerwowi obu drużyn.

## Do zrobienia

- Potwierdzanie i odrzucanie obecności z regułami terminów i limitem 5 graczy.
- Edycja i usuwanie meczów przez administratora.

## Bezpieczeństwo

- Zapytania SQL przez PDO z parametrami.
- Hasła hashowane `password_hash()`.
- Tekst wyświetlany przez `htmlspecialchars()` (funkcja `e()`).
- Token CSRF w każdym formularzu POST.
- Uprawnienia sprawdzane po stronie serwera na każdej stronie i przy każdej akcji.
