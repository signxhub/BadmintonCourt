# ChapDe — Deploy নির্দেশিকা (cPanel + GitHub Actions)

`main` ব্রাঞ্চে push করলেই GitHub Actions নিজে থেকে:
1. সব test চালাবে (fail করলে deploy হবে না)
2. CSS/JS build করবে, production dependency তৈরি করবে
3. SSH দিয়ে কোড server-এ পাঠাবে
4. Migration, cache, cron — সব সেটআপ করবে

GitHub-এর **Actions → Deploy to cPanel → Run workflow** থেকে হাতেও চালানো যায়।

## Server-এ ফোল্ডার

| কী | Path |
|---|---|
| Laravel অ্যাপ (web root-এর বাইরে, নিরাপদ) | `/home/dctxyyca/chapde` |
| Subdomain Document Root | `/home/dctxyyca/badminton.icardbangladesh.com` |
| Database | `dctxyyca_badminton` |
| DB user | `dctxyyca_badminton_admin` |

Document Root-এ শুধু `index.php`, `.htaccess`, `build/`, `icons/`, `sw.js` ইত্যাদি public ফাইল থাকে। `.env` ও সব কোড বাইরে থাকে।

## একবারের সেটআপ (Owner করবেন)

### ১. cPanel-এ Database
**MySQL® Databases** →
- Database: `dctxyyca_badminton`
- User: `dctxyyca_badminton_admin` (একটি শক্ত password দিন, কোথাও লিখে রাখুন)
- User-কে database-এ **ALL PRIVILEGES** দিন

### ২. SSH Key তৈরি
**cPanel → SSH Access → Manage SSH Keys → Generate a New Key**
- Key Name: `badminton_github_deploy`, একটি Key Password দিন (cPanel এটা বাধ্যতামূলক করে), Key Type: RSA 4096
- তৈরি হলে **Manage → Authorize** চাপুন
- **View/Download** (Private Key) থেকে পুরো private key কপি করুন (`-----BEGIN ... PRIVATE KEY-----` থেকে শেষ লাইন পর্যন্ত)

### ৩. GitHub Secrets
GitHub repo → **Settings → Secrets and variables → Actions → New repository secret**

| Secret নাম | মান |
|---|---|
| `SSH_HOST` | cPanel server-এর hostname বা IP (cPanel-এর ডান পাশে "Shared IP Address") |
| `SSH_PORT` | SSH port (সাধারণত `22`; hosting provider আলাদা দিলে সেটি) |
| `SSH_USER` | `dctxyyca` |
| `SSH_PRIVATE_KEY` | ধাপ ২-এর পুরো private key |
| `SSH_PASSPHRASE` | key তৈরির সময় দেওয়া Key Password |
| `DB_PASSWORD` | ধাপ ১-এর database password |

> এগুলো কখনো chat, ইমেইল বা কোডে লিখবেন না — শুধু GitHub Secrets-এ।

### ৪. প্রথম Deploy
কোড `main`-এ merge হলে deploy শুরু হবে। প্রথমবার server-এ `.env` তৈরি হবে, `APP_KEY` ও Web Push key নিজে থেকে তৈরি হবে, আর cron বসে যাবে।

### ৫. প্রথম Admin তৈরি
cPanel → **Terminal** খুলে:

```bash
cd ~/chapde && php artisan chapde:create-admin 01XXXXXXXXX "আপনার নাম"
```

এটি একটি ৬ ডিজিটের PIN চাইবে। এরপর সেই নম্বর ও PIN দিয়ে লগইন করুন।

> cPanel Terminal-এ `php` পুরোনো version হলে `/opt/alt/php82/usr/bin/php artisan …` ব্যবহার করুন। Deploy log-এ "Using PHP: …" লাইনে সঠিক path দেখা যাবে।

## যা স্বয়ংক্রিয়ভাবে চলে (cron)
- প্রতি মিনিটে: background কাজ (notification ইত্যাদি)
- প্রতিদিন রাত ৩:৩০: database backup → `~/chapde/storage/app/backups` (শেষ ১৪টি রাখা হয়)

## সমস্যা হলে
- Deploy log: GitHub → Actions → সর্বশেষ run
- App log: `~/chapde/storage/logs/`
- Maintenance থেকে বের করতে: `php artisan up`
