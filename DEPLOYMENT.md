# Live করার গাইড (Go-Live Checklist)

এই ফাইলে আছে সাইট live করতে আপনাকে কী কী করতে হবে। উপর থেকে নিচে ধাপে ধাপে করুন।

---

## ধাপ ১: কী কী কিনতে/জোগাড় করতে হবে

| জিনিস | কেন লাগবে |
|---|---|
| Domain (যেমন `yourshop.com`) | সাইটের ঠিকানা |
| Hosting: VPS (Ubuntu) অথবা cPanel যেখানে PHP 8.3+ ও MySQL আছে | সাইট চালাতে |
| SSL (HTTPS) | Let's Encrypt ফ্রি। না থাকলে login ও payment নিরাপদ না |
| Email সেবা (SMTP) | Customer-কে order email পাঠাতে (Brevo, Mailgun, Gmail SMTP ইত্যাদি) |
| Payment gateway account | bKash / Nagad / SSLCommerz-এর merchant account |
| Courier account | Pathao / Steadfast / RedX ইত্যাদির API key |

Server-এ লাগবে: **PHP 8.3 বা তার বেশি**, MySQL 8, Nginx অথবা Apache। (Composer ও Node/npm server-এ লাগবে না।)
PHP extension: `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `pdo_mysql`, `bcmath`, `fileinfo`।

---

## ধাপ ২: Server-এ কোড তোলা (npm/Node/Composer কিছুই লাগবে না)

নিজের কম্পিউটারে project ফোল্ডারে এই এক কমান্ড চালান:

```bash
bash build-release.sh
```

এটা CSS/JS build করে, শুধু production-এর PHP package নিয়ে `release.zip` বানায়। ওই ফাইলে সাইট চালানোর সবকিছু আছে, কিন্তু `.env`, `node_modules` ও test নেই।

1. `release.zip` server-এ আপলোড করে ফোল্ডারে unzip করুন (যেমন `/var/www/yourshop`)।
2. Server-এ শুধু PHP ও MySQL থাকলেই হবে।

প্রতিবার কোড বা ডিজাইন বদলালে আবার `bash build-release.sh` চালিয়ে নতুন zip আপলোড করুন। `.env` ও `storage/app/public` (পণ্যের ছবি) মুছবেন না, নতুন zip ওগুলো বদলায় না।

---

## ধাপ ৩: `.env` ফাইল বানানো

1. `.env.production.example` ফাইলটা কপি করে `.env` নাম দিন।
2. যেখানে `CHANGE_ME` লেখা সব ভরুন।

বিশেষ করে এগুলো:

| Key | কী দেবেন |
|---|---|
| `APP_NAME` | দোকানের নাম |
| `APP_URL` | `https://yourshop.com` |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` (বদলাবেন না) |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | নতুন database ও আলাদা user। `root` ব্যবহার করবেন না |
| `ADMIN_PREFIX` | admin panel-এর গোপন নাম, যেমন `manage-x7k2`। তখন লগইন হবে `yourshop.com/manage-x7k2` |
| `MAIL_*` | আপনার SMTP-র তথ্য |
| `DEFAULT_ADMIN_EMAIL`, `DEFAULT_ADMIN_PASSWORD` | প্রথম admin-এর ইমেইল ও কমপক্ষে ১২ অক্ষরের পাসওয়ার্ড |
| `*_WEBHOOK_SECRET` | প্রতিটি payment gateway-র dashboard থেকে |

**সাবধান:** `.env` কখনো Git বা অন্য কাউকে পাঠাবেন না।

---

## ধাপ ৪: Database ও প্রথম সেটআপ

MySQL-এ ফাঁকা database বানিয়ে `.env`-এ নাম দিন, তারপর:

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

`db:seed` এগুলো তৈরি করে: roles ও permissions, ডিফল্ট settings, courier তালিকা, প্রথম admin।

`key:generate` শুধু একদম নতুন server-এ একবার চালাবেন। চালু সাইটে আবার চালালে সবাই logout হয়ে যাবে।

---

## ধাপ ৫: ফোল্ডারের permission

Web server user (সাধারণত `www-data`) যেন এই দুই ফোল্ডারে লিখতে পারে:

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

---

## ধাপ ৬: Web server সেট করা

Domain-এর root অবশ্যই `public/` ফোল্ডারে দেখাতে হবে (পুরো project ফোল্ডারে না)।

Nginx-এর মূল অংশ:

```nginx
server {
    server_name yourshop.com www.yourshop.com;
    root /var/www/yourshop/public;
    index index.php;
    client_max_body_size 10M;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known).* { deny all; }
}
```

তারপর HTTPS চালু করুন:

```bash
sudo certbot --nginx -d yourshop.com -d www.yourshop.com
```

cPanel হলে Document Root `public` ফোল্ডারে সেট করুন।

---

## ধাপ ৭: ব্যাকগ্রাউন্ড কাজ চালু করা (খুব জরুরি)

Order email ও notification queue দিয়ে যায়। Worker না চললে কিছুই যাবে না।

Supervisor ফাইল `/etc/supervisor/conf.d/shop-worker.conf`:

```ini
[program:shop-worker]
command=php /var/www/yourshop/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/yourshop/storage/logs/worker.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start shop-worker:*
```

cPanel-এ Supervisor না থাকলে Cron-এ প্রতি মিনিটে চালান:
`* * * * * cd /var/www/yourshop && php artisan queue:work --stop-when-empty`

প্রতিবার নতুন কোড তোলার পর worker রিস্টার্ট করবেন: `php artisan queue:restart`

---

## ধাপ ৮: Cache চালু করা (গতি বাড়ায়)

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`.env` বদলালে আবার `php artisan config:cache` চালাতে হবে।

---

## ধাপ ৯: Admin panel-এ দোকান সাজানো

`https://yourshop.com/<ADMIN_PREFIX>` এ গিয়ে লগইন করুন, তারপর:

1. **পাসওয়ার্ড বদলান**, আর একজন দ্বিতীয় admin বানিয়ে রাখুন।
2. **Settings:** দোকানের নাম, ফোন, ইমেইল, shipping charge (ঢাকার ভেতরে/বাইরে), free shipping সীমা।
3. **Categories, Brands, Attributes** (Size, Color) বানান।
4. **Products** যোগ করুন: ছবি, দাম, stock। পণ্য `Published` না করলে সাইটে আসবে না।
5. **Roles:** কর্মচারী থাকলে আলাদা account ও ঠিক permission দিন।
6. **Couriers:** courier-এর API key বসান।
7. **Coupon** লাগলে বানান।

---

## ধাপ ১০: Payment চালু করা

1. Gateway-র merchant account থেকে key ও webhook secret নিন।
2. Webhook secret `.env`-এ বসান, তারপর `php artisan config:cache`।
3. Gateway-র dashboard-এ আপনার callback/webhook URL দিন।
4. **আগে sandbox/test mode-এ** একটা order দিয়ে দেখুন, তারপর live mode।

এই কাজে আমার সাহায্য লাগলে key ও URL-এর তথ্য দিন, আমি কনফিগারেশন করে দেব। আসল secret চ্যাটে না পাঠিয়ে সরাসরি server-এর `.env`-এ বসানোই নিরাপদ।

---

## ধাপ ১১: Live করার আগের শেষ পরীক্ষা

নিজে একজন customer হয়ে করুন:

- [ ] হোমপেজ, shop, পণ্যের পেজ ঠিকমতো খুলছে, ছবি আসছে
- [ ] Cart-এ পণ্য যোগ, কুপন দিয়ে ছাড়, দাম ঠিক হিসাব হচ্ছে
- [ ] COD order দিলে success পেজ আসছে, order নম্বর পাচ্ছেন
- [ ] Order দেওয়ার পর email আসছে (না এলে ধাপ ৭ ও `MAIL_*` দেখুন)
- [ ] Admin-এ order দেখা যাচ্ছে, status বদলালে customer-এর পেজে আপডেট হচ্ছে
- [ ] Delivered করলে stock ও রিপোর্ট ঠিক আছে, তারপর customer review দিতে পারছে
- [ ] মোবাইলে সাইট ঠিকমতো দেখাচ্ছে
- [ ] `http://` দিয়ে খুললে `https://` এ চলে যাচ্ছে
- [ ] `yourshop.com/admin` খুললে 404 আসছে (গোপন নাম কাজ করছে)
- [ ] টেস্টের সব order মুছে বা cancel করে stock ঠিক করে নিয়েছেন

---

## ধাপ ১২: Live-এর পর নিয়মিত কাজ

**Backup (সবচেয়ে জরুরি):** প্রতিদিন database-এর backup নিন এবং `storage/app/public` (পণ্যের ছবি) ও `.env` সুরক্ষিত জায়গায় রাখুন।

```bash
mysqldump -u USER -p DATABASE > backup-$(date +%F).sql
```

**নতুন কোড তোলার নিয়ম:**

```bash
php artisan down
# নতুন release.zip আপলোড করে unzip করুন (overwrite)
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```

**প্রতিদিন দেখুন:** Dashboard-এর Pending order ও Low stock, আর Payments পেজে আটকে থাকা payment।

**সমস্যা হলে** `storage/logs/laravel-*.log` ফাইল দেখুন। সাইট ভেঙে গেলে ওই লাইনটা আমাকে পাঠান।

---

## সংক্ষেপে: ক্রম

1. Domain, hosting, SSL, SMTP, payment/courier account নিন
2. নিজের কম্পিউটারে `bash build-release.sh`, তারপর `release.zip` আপলোড ও unzip
3. `.env` ভরুন
4. `migrate`, `db:seed`, `storage:link`
5. Permission, Nginx, HTTPS
6. Queue worker চালু
7. Cache চালু
8. Admin-এ পণ্য ও settings সাজান
9. Payment sandbox-এ পরীক্ষা, তারপর live
10. পুরো পরীক্ষার তালিকা মেলান, backup চালু করুন, তারপর সবাইকে জানান
