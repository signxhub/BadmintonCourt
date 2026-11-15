# ChapDe – Badminton Club Management System

একটি ফিজিক্যাল ব্যাডমিন্টন কোর্টের জন্য mobile-first ক্লাব ম্যানেজমেন্ট ওয়েব অ্যাপ (PWA)।

- **Live:** https://badminton.icardbangladesh.com
- **Specification:** [docs/ChapDe-SRS.md](docs/ChapDe-SRS.md)
- **Deploy guide:** [docs/DEPLOY.md](docs/DEPLOY.md)
- **Stack:** Laravel 12 · Livewire 3 · Tailwind CSS 4 · MySQL · LiteSpeed (cPanel)

## Local development

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan chapde:create-admin 01700000000 "Admin"
npm run build && php artisan serve
```

Demo data (local only): `php artisan migrate:fresh && php artisan db:seed --class=DemoSeeder`
– admin `01711000001` / PIN `482915`, member `01811000000` / PIN `5831`.

Tests: `php artisan test`

## Customisation (no code needed)
- **Name, Bangla name, tagline & logo:** Admin → সেটিংস
- **Every Bangla UI text:** Admin → টেক্সট (defaults live in `lang/bn/*.php`)
- **Manager permissions:** Admin → পারমিশন
- **Scoring rules, match fee, bKash/Nagad numbers:** Admin → সেটিংস

## Modules
Queue & fair rotation · balanced matchmaking · live scoring (TV mode at `/tv`) · contribution rating & leaderboard ·
wallet ledger with top-up verification, refunds and free play · tournaments (knockout / league / groups) ·
club finance (accounts, funds, loans) · PDF/Excel reports · inventory · maintenance · notices · in-app + web push notifications.

Business rules live in `app/Domain/*` (services) and are covered by tests in `tests/`.
