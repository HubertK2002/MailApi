# HK Mail — API (backend)

Laravel API do **odbioru i wysyłki poczty przez [Resend](https://resend.com)**, z GraphQL (Lighthouse) dla klienta pocztowego. Jedna instancja obsługuje:

- **admina** (prywatna skrzynka na domenie, zakładki adresów, panel kont demo i zgłoszeń),
- **konta demo** (efemeryczne, zakładane tokenem, izolowane) — do prezentacji aplikacji.

Klient (frontend) jest w osobnym repo (**MailClient**).

---

## Wymagania (serwer Linux, np. Ubuntu 22.04/24.04)

- **PHP 8.3+** (projekt wymaga `^8.3`) z rozszerzeniami: `pdo_pgsql`, `pgsql`, `mbstring`, `xml`, `curl`, `bcmath`, `intl`, `zip`
- **Composer 2**
- **PostgreSQL 14+**
- **Nginx** (lub Apache) + **PHP-FPM**
- Proces w tle na **kolejkę** (systemd/Supervisor) — wymagany do dociągania treści i załączników
- **cron** — do sprzątania wygasłych kont demo
- Konto **Resend** z **domeną zweryfikowaną do wysyłki** oraz skonfigurowanym **inbound** (rekordy MX)

Instalacja pakietów (Ubuntu, przykład):

```bash
# Na starszych Ubuntu nowszy PHP bywa poza domyślnym repo — dodaj PPA:
sudo add-apt-repository ppa:ondrej/php && sudo apt update

sudo apt install -y php8.3-cli php8.3-fpm php8.3-pgsql php8.3-mbstring \
  php8.3-xml php8.3-curl php8.3-bcmath php8.3-intl php8.3-zip \
  postgresql nginx unzip
# Composer:
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
```

> Wersję PHP (`8.3`/`8.4`/`8.5`) dobierz do dostępnej w repo — projekt wymaga min. 8.3.
> W przykładach Nginx/systemd użyj tej samej wersji (np. `php8.3-fpm.sock`).

---

## Instalacja krok po kroku

```bash
# 1. Kod (np. do /var/www/hkmail-api)
cd /var/www && git clone <URL_REPO> hkmail-api && cd hkmail-api

# 2. Zależności (produkcyjnie, bez dev)
composer install --no-dev --optimize-autoloader

# 3. Konfiguracja
cp .env.example .env
php artisan key:generate
nano .env            # uzupełnij (patrz sekcja niżej)

# 4. Baza danych (utwórz rolę i bazę)
sudo -u postgres psql -c "CREATE USER hkmail WITH PASSWORD 'MOCNE_HASLO';"
sudo -u postgres psql -c "CREATE DATABASE hkmail OWNER hkmail;"

# 5. Migracje + konto admina (z .env)
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder --force

# 6. Uprawnienia do zapisu
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# 7. Cache produkcyjny (przyspiesza)
php artisan config:cache
php artisan view:cache
```

> Uwaga: `php artisan route:cache` zadziała tylko, gdy w trasach nie ma domknięć (closures). Domyślny `routes/web.php` ma jedno (`/`) — usuń je albo pomiń `route:cache`.

---

## Konfiguracja `.env` (kluczowe)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.twojadomena.pl

# Baza
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hkmail
DB_USERNAME=hkmail
DB_PASSWORD=MOCNE_HASLO

# Kolejka (job dociągający treść/załączniki)
QUEUE_CONNECTION=database

# Resend
RESEND_API_KEY=re_...                 # z panelu Resend
RESEND_WEBHOOK_SECRET=whsec_...        # Signing Secret webhooka

# Wysyłka maili aplikacji (kody odblokowania, powiadomienia o zgłoszeniach)
MAIL_MAILER=resend
MAIL_FROM_ADDRESS=noreply@twojadomena.pl

# Konto admina (seeder tworzy je z tych wartości)
ADMIN_NAME="Imię Nazwisko"
ADMIN_EMAIL=admin@twojadomena.pl
ADMIN_PASSWORD=BARDZO_MOCNE_HASLO
ADMIN_BACKUP_EMAIL=twoj-prywatny@gmail.com   # tu idą kody odblokowania i zgłoszenia

# Konta demo
DEMO_REGISTRATION_ENABLED=true         # false = wyłącza zakładanie kont demo
DEMO_DOMAIN=twojadomena.pl             # adresy: demo-<nazwa>@twojadomena.pl
DEMO_ADDRESS_PREFIX=demo-
DEMO_ACCOUNT_TTL_DAYS=7                 # po ilu dniach kasować konto demo
DEMO_DEFAULT_MAX_ACCOUNTS=3            # limit kont na token
DEMO_REPORT_CONTACT=zgloszenia@twojadomena.pl
```

Po każdej zmianie `.env` na produkcji: `php artisan config:cache`.

---

## Nginx + PHP-FPM (API)

Docroot to katalog **`public/`**.

```nginx
server {
    listen 80;
    server_name api.twojadomena.pl;
    root /var/www/hkmail-api/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

HTTPS: `sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx -d api.twojadomena.pl`.

---

## Worker kolejki (wymagany)

Odbierana poczta jest dociągana z Resenda w tle — bez działającego workera treść i załączniki się nie pobiorą. Uruchom go jako usługę systemd:

`/etc/systemd/system/hkmail-worker.service`:

```ini
[Unit]
Description=HK Mail queue worker
After=network.target postgresql.service

[Service]
User=www-data
Restart=always
WorkingDirectory=/var/www/hkmail-api
ExecStart=/usr/bin/php artisan queue:work --sleep=1 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable --now hkmail-worker
# po każdym wdrożeniu nowego kodu przeładuj workera:
sudo systemctl restart hkmail-worker
```

---

## Harmonogram (sprzątanie kont demo)

Kasowanie wygasłych kont demo (z mailami, plikami, tokenami) robi `php artisan demo:cleanup`, uruchamiane przez scheduler. Dodaj do crona użytkownika `www-data`:

```cron
* * * * * cd /var/www/hkmail-api && php artisan schedule:run >> /dev/null 2>&1
```

---

## Resend (poczta)

1. **Wysyłka** — dodaj i zweryfikuj domenę w Resend → *Domains* (rekordy DKIM/SPF). Bez tego wysyłka zwróci błąd.
2. **Odbiór (inbound)** — skonfiguruj rekordy **MX** domeny na Resend (*Emails → Receiving*).
3. **Webhook** — w Resend → *Webhooks* dodaj endpoint dla zdarzenia `email.received`:
   ```
   https://api.twojadomena.pl/api/webhooks/resend
   ```
   Skopiuj **Signing Secret** do `RESEND_WEBHOOK_SECRET` w `.env`.

---

## CORS

Klient (frontend) działa na innym adresie, więc w [`config/cors.php`](config/cors.php) ustaw `allowed_origins` na URL klienta (zamiast `*`):

```php
'allowed_origins' => ['https://poczta.twojadomena.pl'],
```

---

## Aktualizacja (kolejne wdrożenia)

```bash
cd /var/www/hkmail-api
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan view:cache
sudo systemctl restart hkmail-worker
```

---

## Checklista bezpieczeństwa (produkcja)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] Mocne `ADMIN_PASSWORD` i `DB_PASSWORD`
- [ ] `.env` poza kontrolą wersji (jest w `.gitignore`) i z restrykcyjnymi uprawnieniami
- [ ] HTTPS na API i kliencie
- [ ] `allowed_origins` w CORS zawężone do adresu klienta
- [ ] Domena zweryfikowana do wysyłki w Resend; webhook z poprawnym `RESEND_WEBHOOK_SECRET`
- [ ] Działający worker kolejki i cron `schedule:run`

---

## Przydatne komendy

```bash
php artisan demo:token --accounts=3 --note="dla kogo"   # token do zakładania kont demo
php artisan demo:cleanup                                  # ręczne sprzątanie
php artisan migrate:status                                # stan migracji
```
