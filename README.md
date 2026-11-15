# ChapDe — Badminton Club Management System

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

Tests: `php artisan test`

## Customisation (no code needed)
- **Name, Bangla name, tagline & logo:** Admin → সেটিংস
- **Every Bangla UI text:** Admin → টেক্সট (defaults live in `lang/bn/*.php`)
- **Manager permissions:** Admin → পারমিশন
