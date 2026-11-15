# ChapDe — Badminton Club Management System

> **সংস্করণ:** ২.০ (মূল SRS v1.0 থেকে পুনর্বিন্যস্ত) · **তারিখ:** ১৫ নভেম্বর ২০২৬
> **Live site:** https://badminton.icardbangladesh.com
> **অবস্থা:** Development-এর আগে চূড়ান্ত অনুমোদনের জন্য — নিচের [অংশ ১২: খোলা প্রশ্ন](#১২-খোলা-প্রশ্ন--অনুমোদন-প্রয়োজন) দেখুন।

এই ডকুমেন্টে মূল SRS-এর সব নিয়ম রাখা হয়েছে, কিন্তু Developer-এর কাজের ক্রমে সাজানো হয়েছে:
**কী বানাবো → কারা ব্যবহার করবে → প্রতিটি Module-এর নিয়ম → Data Model → Algorithm → Tech → Roadmap → খোলা প্রশ্ন।**

চিহ্ন: ✅ = নিশ্চিত সিদ্ধান্ত · 🟡 = প্রস্তাবিত ডিফল্ট (অনুমোদন দরকার) · 🔒 = অনুমোদন ছাড়া Developer বদলাতে পারবে না

---

## সূচিপত্র

1. [এক নজরে](#১-এক-নজরে)
2. [Scope](#২-scope)
3. [Role ও Permission](#৩-role-ও-permission)
4. [Module-ভিত্তিক Business Rules](#৪-module-ভিত্তিক-business-rules)
5. [Algorithm ও Formula](#৫-algorithm-ও-formula)
6. [State Machine ও Workflow](#৬-state-machine-ও-workflow)
7. [Data Model](#৭-data-model)
8. [Screen ও Navigation](#৮-screen-ও-navigation)
9. [Technical Architecture](#৯-technical-architecture)
10. [Security ও Non-functional](#১০-security-ও-non-functional)
11. [Roadmap](#১১-roadmap)
12. [খোলা প্রশ্ন / অনুমোদন প্রয়োজন](#১২-খোলা-প্রশ্ন--অনুমোদন-প্রয়োজন)
13. [Acceptance Criteria (UAT)](#১৩-acceptance-criteria-uat)

---

## ১. এক নজরে

**ChapDe** একটি mobile-first ওয়েব অ্যাপ (PWA) যা একটি ফিজিক্যাল ব্যাডমিন্টন কোর্টের পুরো ক্লাব পরিচালনা করবে — খাতা, Spreadsheet আর মেসেজ-নির্ভর অপারেশনের বদলে।

| লক্ষ্য | কীভাবে |
|---|---|
| এক কোর্টে এক সময়ে এক ম্যাচ | Server-side atomic lock |
| সদস্যদের কাছে স্বচ্ছতা | Queue position, Live score, Rating, Wallet ledger সবাই দেখতে পারে |
| হিসাবের নির্ভুলতা | Immutable ledger, DECIMAL, reversal-only correction |
| দায়িত্ব আলাদা | Admin / Manager / Member + granular permission |
| সবকিছুর প্রমাণ | Score ও Financial সব পরিবর্তন Audit Log-এ |
| ভবিষ্যৎ প্রস্তুতি | DB-তে `courts` table থাকবে; v1-এ একটি কোর্টই সক্রিয় |

---

## ২. Scope

### ২.১ প্রথম সংস্করণ (v1) — ✅ নিশ্চিত

| বিষয় | সিদ্ধান্ত |
|---|---|
| কোর্ট | একটি |
| ম্যাচ | শুধু ডাবলস — ২ বনাম ২, প্রতি ম্যাচে ৪ জন |
| বুকিং | Match-based (Time-slot নয়); সদস্য নিজের জন্য একটি Player Slot বুক করেন |
| Concurrency | এক সময়ে সর্বোচ্চ একটি `In Progress` ম্যাচ |
| Wallet | সব সদস্যের জন্য বাধ্যতামূলক |
| Match Fee | ৳৩০ / খেলোয়াড় / ম্যাচ (Settings থেকে পরিবর্তনযোগ্য, প্রতি ম্যাচে snapshot) |
| Client | Responsive mobile-first web app, PWA installable |
| Offline | শুধু আগে দেখা তথ্যের cache; Offline-এ Score/Payment finalize হবে না |
| ভাষা | বাংলা UI; পরে ইংরেজি localization সম্ভব (শুরু থেকেই translation file ব্যবহার করবো) |
| Notification | শুধু In-app (+ shareable text/link) |

### ২.২ v1-এর বাইরে (আলাদা Scope/Budget)

একাধিক কোর্ট · Singles · Online Payment Gateway API · WhatsApp Business API · Push/Email/SMS · Advanced league automation · Partner preference / Fixed team (অনুমোদন ছাড়া নয়)

---

## ৩. Role ও Permission

### ৩.১ Role

| Role | কী করতে পারেন |
|---|---|
| **Admin** | সবকিছু: সদস্য/Manager, permission, booking, queue, matchmaking, **Free Play অনুমোদন**, scoring settings, tournament, wallet, **refund**, finance, report, system settings, audit log |
| **Manager** | Admin যা permission দেবেন: booking/queue operation, team assignment, match start/end, live score + individual credit, top-up/payment verification, tournament operation। **Free Play অনুমোদন করতে পারবেন না** 🔒 |
| **Member** | নিজের profile, booking, queue position, wallet/top-up request/history, live score, match history, rating/leaderboard, tournament registration, notice |

### ৩.২ Granular Permission তালিকা

Admin প্রতিটি Manager-কে আলাদাভাবে এগুলো দিতে/সরাতে পারবেন:

| Permission key | কাজ |
|---|---|
| `booking.manage` | অন্যের হয়ে booking, cancel |
| `queue.edit` | Queue override (কারণ বাধ্যতামূলক) |
| `match.team_override` | Matchmaking-এর দল পরিবর্তন |
| `match.start` / `match.complete` | ম্যাচ শুরু / শেষ |
| `score.edit` | Live score + individual credit + undo |
| `score.correct_completed` | Completed ম্যাচের score correction |
| `payment.collect` | Cash গ্রহণ |
| `topup.verify` | bKash/Nagad top-up যাচাই |
| `tournament.manage` | Tournament তৈরি ও পরিচালনা |
| `finance.view` / `finance.manage` | Income/Expense দেখা / এন্ট্রি |
| `inventory.manage` · `maintenance.manage` · `notice.manage` | Operations |
| `report.export` | PDF/Excel export |

**Admin-only (কাউকে দেওয়া যাবে না):** Free Play অনুমোদন, Refund অনুমোদন, Wallet Admin Adjustment, Permission পরিবর্তন, System Settings।

> Authorization সবসময় **Backend-এ** (Laravel Policy/Gate)। শুধু বাটন লুকানো যথেষ্ট নয়। Admin/Manager-এর সব গুরুত্বপূর্ণ কাজ Audit Log-এ যাবে।

---

## ৪. Module-ভিত্তিক Business Rules

### ৪.১ Member ও Profile
- Registration → Admin approval → Active (🟡 দেখুন প্রশ্ন Q3)।
- Profile: নাম, ফোন, ছবি, playing hand (ঐচ্ছিক), যোগদানের তারিখ, status (Pending / Active / Suspended / Left)।
- প্রতিটি Active member-এর জন্য স্বয়ংক্রিয়ভাবে একটি Wallet তৈরি হবে।

### ৪.২ Booking ও Queue 🔒
- সদস্য নিজের জন্য **একটি Player Slot** বুক করেন। একটি Match = একটি Booking Unit (৪ slot)।
- **একজন সদস্যের একই সময়ে সর্বোচ্চ একটি active booking/queue entry।** (DB unique constraint + service check)
- Queue = **FIFO + Fair Rotation** — সদ্য খেলা সদস্যের চেয়ে অপেক্ষমাণ সদস্য অগ্রাধিকার পাবেন। (Algorithm: [৫.১](#৫১-queue--fair-rotation))
- চারজনের বেশি অপেক্ষমাণ থাকলে Fair Rotation অনুযায়ী পরবর্তী Group; প্রথম চারজনকে বারবার নয়।
- সদস্য নিজের Queue Position ও পরবর্তী ম্যাচের অবস্থা দেখতে পারবেন।
- Admin/`queue.edit` Manager override করতে পারবেন — **কারণ বাধ্যতামূলক + Audit Log।**
- Booking record-এ থাকবে: member, match, slot status, **fee snapshot**, created time, wallet transaction reference।
- Booking confirmation ও Wallet deduction **একই DB transaction-এ**; ব্যর্থ হলে দুটোই rollback। একাধিক ডিভাইস থেকে একসাথে বুক করলেও double deduction হবে না।
- Maintenance Mode চালু থাকলে নতুন Booking বন্ধ।

### ৪.৩ Matchmaking
- চারজন হলে সিস্টেম সম্ভাব্য ৩টি 2-vs-2 বিভাজনের মধ্যে **Team Average Rating-এর পার্থক্য সবচেয়ে কম** এমনটি প্রস্তাব করবে। ✅
- Admin/`match.team_override` Manager Manual Override করতে পারবেন — আগের/পরের দল, কারণ, ব্যবহারকারী, সময় সংরক্ষণ। ✅
- ম্যাচ শুরুর পর দল পরিবর্তন: বিশেষ permission + Audit Log।

### ৪.৪ Live Scoring 🔒
- Score দেবেন Admin বা `score.edit` Manager।
- **প্রতি পয়েন্টে এক ট্যাপ:** কোন খেলোয়াড় credit পাবেন তা বাছাই করলেই → তার Team Score +1 এবং তার Individual Score +1 একসাথে।
- Score Event সংরক্ষণ: `match_id, game_id, team_id, credited_player_id, sequence, timestamp, created_by` — **append-only**।
- WebSocket/Broadcasting দিয়ে সব দর্শকের স্কোর রিফ্রেশ ছাড়া আপডেট।
- **Undo/Correction:** পুরোনো Event মুছবে না; reversal event তৈরি হবে। কারণ, before/after, actor, timestamp Audit Log-এ।
- **Admin-configurable rules:** Points per Game, Best of 1/3, Deuce On/Off, Winning Margin, Maximum Points (cap)। ম্যাচ তৈরির সময় **rules snapshot**; চলমান ম্যাচে বদলাবে না।
- **Complete-এর শর্ত:** ৪ জনের Individual Score-এর যোগফল = সব Game-এ দুই দলের মোট পয়েন্ট। না মিললে Complete হবে না।
- UI-তে স্পষ্ট লেখা থাকবে: *"Individual Credit ক্লাবের অভ্যন্তরীণ Contribution Metric; এটি BWF-এর আনুষ্ঠানিক পরিসংখ্যান নয়।"*
- Completed ম্যাচের correction: Admin বা `score.correct_completed`; কারণ বাধ্যতামূলক; MR/PR পুনর্গণনা।

### ৪.৫ Rating ও Leaderboard 🔒
- নাম: **Individual Contribution Rating (ICR)** — যাতে কেউ একে official skill ranking না ভাবেন।
- Formula: [৫.৩](#৫৩-rating-formula)।
- Regular + Tournament দুই ধরনের Completed ম্যাচই একই PR-এ। ✅
- Cancelled / Abandoned / Incomplete ম্যাচ Rating-এ নয়।
- UI-তে ২ দশমিক ঘর; ভেতরে raw precision।
- **Qualified Leaderboard:** ≥ ৫টি eligible completed match ✅ · **Overall Leaderboard:** সবাই।
- সমান PR → Shared Rank (🟡)।
- **Statistics:** Total Matches, Wins, Losses, Win %, Total Individual Points, Average/Highest MR, Recent form, Partner stats, Head-to-Head, Best Win Streak।
- **Achievements:** Most Matches, Highest Rating, Most Improved, Best Win Streak।

### ৪.৬ Wallet ও Payment 🔒
- প্রতি সক্রিয় সদস্যের Wallet বাধ্যতামূলক; Wallet ছাড়া Booking নয়। ✅
- Top-up মাধ্যম: Cash, bKash, Nagad (Admin অন্য মাধ্যম যোগ করতে পারবেন)।
- **Immutable Ledger** — Balance সরাসরি Edit করা যাবে না। Transaction type:

| Type | দিক |
|---|---|
| `deposit` | + |
| `match_fee` | − |
| `refund` | + (Wallet-এ ফেরত হলে) |
| `adjustment` | ± (Admin-only, কারণসহ) |
| `tournament_fee` | − (যদি Q-তে অনুমোদিত হয়) |

- প্রতিটি transaction-এ: amount, direction, member, method, reference, status, actor, approver, timestamp, note, **idempotency key** (duplicate রোধে)।
- Wallet Balance = Ledger-এর যোগফল; নিয়মিত reconcile job।
- **Wallet Balance ক্লাবের আয় নয়, Liability।** Match Fee কাটলে তবেই Income।
- **Top-up flow:** Member request (method + TrxID/receipt ছবি) → Manager (`topup.verify`) যাচাই → Deposit তৈরি। Cash হলে Manager (`payment.collect`) সরাসরি এন্ট্রি দেবেন।
- **Refund:** প্রতিটি ক্ষেত্রে Admin সিদ্ধান্ত — হবে কি না, কত, Wallet-এ নাকি বাইরে। স্বয়ংক্রিয় refund নয়। ✅
- **Free Play:** শুধু Admin অনুমোদন; নির্দিষ্ট সদস্য বা নির্দিষ্ট match slot-এর জন্য। Fee ৳০, deduction ও income শূন্য, কিন্তু Score/Rating/Stats স্বাভাবিক। Reason, Admin ID, সময়, booking সংরক্ষণ। ✅

### ৪.৭ Tournament
- Admin/`tournament.manage` তৈরি করবেন: নাম, বিবরণ, Registration Start/End, Entry Fee, Format, Rules, Status।
- Format: Group Stage, League (Round Robin), Knockout (QF/SF/Final); Fixture ও Standings।
- একই Live Scoring Engine; প্রতিটি Tournament Match-এ `tournament_id`।
- Regular Queue থেকে আলাদা, কিন্তু একই কোর্ট → **Tournament ও Regular ম্যাচ একসাথে চলবে না।**
- Standings, Champion, Runner-up, History, Statistics।

### ৪.৮ Club Finance
Dashboard-এ আলাদা দেখাবে: **Cash / Bank / MFS Balance · Wallet Liability · Income · Expense · Available Club Balance**।

| বিভাগ | উদাহরণ |
|---|---|
| Income | Match Fee, Tournament Entry Fee, Donation, Sponsorship |
| Expense | Shuttlecock, Racket, Net, Electricity, Rent, Cleaning, Repair |
| Funds | নির্দিষ্ট উদ্দেশ্যের তহবিল (আলাদা fund ledger) |
| Loan | Payable / Receivable আলাদা |
| Donation/Investment | উৎস, ব্যক্তি/প্রতিষ্ঠান, তারিখ, reference |
| Payment Accounts | Cash, Bank, bKash, Nagad — প্রতিটি আলাদা account |

প্রতি এন্ট্রিতে: date, category, amount, account, reference, note, receipt attachment, created_by, approved_by। **Delete নয় — reversal।** টাকা সবসময় `DECIMAL(12,2)`।

### ৪.৯ Inventory, Maintenance, Notice
- **Inventory:** name, category, quantity, purchase date, cost, condition; stock movement (in/out/damaged/lost/adjust); Low Stock Alert।
- **Maintenance:** Court closure, net/light repair, electricity, cleaning, damage report, schedule। **Maintenance Mode** → নতুন booking বন্ধ; চলমান ম্যাচের সিদ্ধান্ত Admin।
- **Notice:** প্রকাশ, pin, expiry; Member Dashboard ও notification-এ দেখাবে।

### ৪.১০ Dashboard, Report, Notification
- **Dashboard:** আজকের ম্যাচ, Waiting Queue, Live Match, Next Ready Match · মোট/নতুন সদস্য, Wallet Liability, আজ/মাসের Income-Expense, Account balance · Pending Top-up, Refund request, Maintenance alert, Tournament status।
- **Report (PDF + Excel, filter: date/member/type/status):** Daily/Monthly Income-Expense, Match/Booking, Payment, Refund, Wallet Liability, Account Reconciliation, Inventory।
- **In-app Notification:** Booking Full, Team Assigned, Match Ready/Starting, Result, Rating Updated, Top-up Verified, Refund Decision, Low Wallet Balance, Tournament Registration, Notice।
- Result/Leaderboard/Fixture-এর shareable text/link (WhatsApp-এ copy-paste করার জন্য)।

---

## ৫. Algorithm ও Formula

### ৫.১ Queue / Fair Rotation
🟡 প্রস্তাবিত বাস্তবায়ন (Q1 দেখুন):

```
প্রত্যেক queue entry-র priority key = (sessionGamesPlayed ASC, queuedAt ASC)

- sessionGamesPlayed = আজকের সেশনে সদস্য কতটি ম্যাচ খেলেছেন
- ম্যাচ শেষ করে আবার queue-তে ঢুকলে queuedAt নতুন হয় → স্বাভাবিকভাবেই পেছনে যান
- পরবর্তী Group = priority অনুযায়ী প্রথম ৪ জন
```
ফলে: যিনি কম খেলেছেন তিনি আগে; সমান হলে যিনি আগে এসেছেন তিনি আগে।

### ৫.২ Matchmaking (Team Balance)
৪ জন খেলোয়াড় {a, b, c, d}-এর মাত্র ৩টি বিভাজন সম্ভব: `ab|cd`, `ac|bd`, `ad|bc`।

```
D = | avg(Team A rating) − avg(Team B rating) |
সবচেয়ে কম D-এর বিভাজন প্রস্তাব করা হবে।
Tie হলে: যে বিভাজনে আগের ম্যাচের partner জুটি পুনরাবৃত্তি হয় না সেটি।
```
উদাহরণ: Rating 33, 20, 41, 50 → Team A (33, 41) avg 37, Team B (20, 50) avg 35 → **D = 2**।

**Unrated সদস্য** 🟡 (Q-তালিকা #2): সেই সদস্যের রেটিং হিসেবে ক্লাবের Qualified সদস্যদের median PR ব্যবহার (neutral baseline), যতক্ষণ না তিনি প্রথম ম্যাচ শেষ করেন।

### ৫.৩ Rating Formula 🔒

**Match Rating (MR):**
```
MR = (Individual Player Score ÷ Total Match Score) × 100
```
Total Match Score = ঐ ম্যাচের **সব সম্পন্ন Game-এ দুই দলের মোট পয়েন্ট** (Best of 3 হলে Game 1 + 2 + প্রয়োজনে 3)।

**Overall Player Rating (PR):**
```
PR = (সব eligible MR-এর যোগফল) ÷ (eligible completed ম্যাচের সংখ্যা)
```
উদাহরণ: Individual 8, 7, 6, 5 · Total 26 → MR = 30.77, 26.92, 23.08, 19.23 (যোগফল ১০০%)।
উদাহরণ: MR 33, 50, 60, 20 → PR = 40.75।

> লক্ষ্য করুন: ডাবলসে গড় MR স্বাভাবিকভাবে ~২৫। PR > ২৫ মানে গড়ের চেয়ে বেশি contribution।

PR cache করা হবে (`player_ratings`), কিন্তু `player_match_stats` থেকে যেকোনো সময় পুনর্গণনা সম্ভব।

---

## ৬. State Machine ও Workflow

### ৬.১ Match Status

```mermaid
stateDiagram-v2
    [*] --> Open
    Open --> Waiting: প্রথম সদস্য যোগ
    Waiting --> Full: ৪ জন পূর্ণ
    Full --> Waiting: কেউ cancel করলেন
    Full --> Confirmed: যাচাই সম্পন্ন
    Confirmed --> Ready: দল নির্ধারিত
    Ready --> InProgress: কোর্ট খালি + Start
    InProgress --> Completed: Score validation পাস
    InProgress --> Abandoned
    Open --> Cancelled
    Waiting --> Cancelled
    Full --> Cancelled
    Confirmed --> Cancelled
    Ready --> Cancelled
    Ready --> NoShow
    Completed --> [*]
    Cancelled --> [*]
    Abandoned --> [*]
    NoShow --> [*]
```

Backend-এ invalid transition প্রত্যাখ্যান। `Completed / Cancelled / Abandoned / No-show` terminal।

### ৬.২ সাধারণ ম্যাচ Workflow
1. Member Login → Queue/Open Match-এ যোগ দেন।
2. System Wallet Balance ও eligibility যাচাই করে; একই transaction-এ booking + ledger entry।
3. ৪ জন হলে → Full → Fair Rotation অনুযায়ী Group।
4. Balanced team প্রস্তাব → Manager প্রয়োজনে override → Ready।
5. কোর্ট খালি হলে Start → In Progress (**atomic check:** অন্য কোনো In Progress নেই — দুই Manager একসাথে চাপলেও একজনই সফল)।
6. Manager প্রতি পয়েন্টে Individual Credit দেন; সবাই লাইভ দেখেন।
7. শেষে Score validation → Completed।
8. চারজনের MR ও PR পুনর্গণনা।
9. Notification: Result, Rating Updated, পরবর্তী ম্যাচ Ready।

### ৬.৩ Wallet Ledger Flow
```mermaid
flowchart LR
    M[Member] -->|Top-up request + TrxID| P[Pending Top-up]
    P -->|Manager verify| D[Deposit +]
    D --> W[(Wallet Ledger)]
    B[Booking] -->|একই DB transaction| F[Match Fee −]
    F --> W
    F --> I[Club Income]
    A[Admin] -->|অনুমোদন| R[Refund +]
    R --> W
    A -->|কারণসহ| J[Adjustment ±]
    J --> W
    W -.->|যোগফল| L[Wallet Liability]
```

---

## ৭. Data Model

প্রাথমিক Table তালিকা (Phase 0-তে পূর্ণ ERD + data dictionary দেওয়া হবে):

| Domain | Tables |
|---|---|
| Identity & Access | `users`, `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `player_profiles` (spatie/laravel-permission) |
| Court & Match | `courts`, `matches`, `match_teams`, `match_players`, `match_games`, `bookings`, `queue_entries`, `team_overrides` |
| Scoring & Rating | `score_events` (append-only), `player_match_stats`, `player_ratings` |
| Tournament | `tournaments`, `tournament_entries`, `tournament_teams`, `tournament_rounds`, `tournament_matches`, `tournament_standings` |
| Wallet | `wallets`, `wallet_transactions`, `topup_requests`, `refunds`, `free_play_grants` |
| Accounting | `financial_accounts`, `account_transactions`, `income_categories`, `expense_categories`, `funds`, `fund_transactions`, `loans` |
| Operations | `inventory_items`, `inventory_movements`, `maintenance_records`, `notices`, `notifications` |
| System | `activity_logs` (audit), `system_settings`, `attachments` |

**Integrity নিয়ম:**
- টাকা `DECIMAL(12,2)` — কখনো FLOAT নয়।
- Unique: `(match_id, user_id)` in `match_players`; একজনের একটির বেশি active `queue_entries` নয়।
- এক কোর্টে একটির বেশি `in_progress` নয় — `SELECT … FOR UPDATE` lock + generated column-এর উপর unique index।
- `score_events` ও `wallet_transactions`-এ idempotency key (unique)।
- `matches`-এ `fee_snapshot` ও `rules_snapshot` (JSON)।
- Score/Financial data-তে soft/hard delete নিষিদ্ধ — শুধু reversal।
- Audit log: actor, action, entity, before/after, reason, timestamp, IP/device।

---

## ৮. Screen ও Navigation

Mobile-first; নিচে Bottom Navigation (Member): **হোম · কিউ · লাইভ · লিডারবোর্ড · ওয়ালেট**

| Screen | কে | প্রধান কনটেন্ট |
|---|---|---|
| Login / Register | সবাই | ফোন + পাসওয়ার্ড, registration → approval |
| Member Home | Member | Wallet balance, Queue position, Next match, Live match, নিজের Rating, Notice |
| Queue / Booking | Member | Join / Leave, অপেক্ষমাণ তালিকা, পরবর্তী Group |
| Live Scoreboard | সবাই | বড় স্কোর, Game score, player contribution, status (TV/projector mode সহ) |
| Leaderboard | সবাই | Qualified / Overall tab |
| Player Profile | সবাই | Match history, Rating graph, Stats, Achievements |
| Wallet | Member | Balance, Top-up request, Transaction history |
| Tournament | সবাই | Registration, Fixture, Standings, Result |
| Manager Console | Manager | Queue control, Team assign, **Scoring pad** (৪টি বড় বাটন = ৪ খেলোয়াড় + Undo), Top-up verify |
| Admin Dashboard | Admin | Operations + Finance overview |
| Members | Admin | Directory, approval, role/permission |
| Finance | Admin/permitted | Income, Expense, Funds, Accounts, Reports |
| Inventory / Maintenance | Admin/permitted | Stock, condition, schedule |
| Settings / Audit | Admin | Scoring rules, Fees, Permissions, Logs |

---

## ৯. Technical Architecture

| Layer | প্রস্তাব (🟡 Q4–Q6 দেখুন) |
|---|---|
| Backend | **Laravel 12**, PHP 8.3; business logic `app/Actions` / `app/Services`-এ |
| Database | MySQL 8 / MariaDB 10.6+ (InnoDB) |
| Frontend | **Blade + Livewire 3 + Alpine.js + Tailwind CSS** (SPA-এর মতো অভিজ্ঞতা, কিন্তু cPanel-এ সহজ deploy) |
| Realtime | Laravel Broadcasting → **Pusher Channels** (shared hosting-এ নিজের WebSocket server চালানো যায় না); fallback: ৩ সেকেন্ড polling |
| Auth & Permission | Laravel Breeze/Fortify + `spatie/laravel-permission` |
| Audit | `spatie/laravel-activitylog` + নিজস্ব financial/score audit |
| Export | `barryvdh/laravel-dompdf` (বাংলা ফন্টসহ) + `maatwebsite/excel` |
| PWA | Manifest + Service Worker (read-only cache) |
| Queue/Scheduler | `database` queue driver + cPanel Cron (`schedule:run` প্রতি মিনিট) |
| Test | Pest — concurrency, wallet, score, rating, refund |
| Hosting | cPanel, `badminton.icardbangladesh.com`, document root → `public/`, HTTPS |
| Deploy | GitHub → (SSH/FTP) cPanel; Vite build CI-তে হবে, `public/build` deploy হবে |

**কোড কাঠামো (প্রস্তাবিত):**
```
app/
  Actions/        Booking/JoinQueue, Match/StartMatch, Scoring/RecordPoint, Wallet/PostTransaction …
  Domain/         Matchmaking/TeamBalancer, Queue/FairRotation, Rating/RatingCalculator
  Enums/          MatchStatus, TransactionType, …
  Livewire/       Member/*, Manager/*, Admin/*
  Models/
  Policies/
lang/bn/          সব UI টেক্সট
```

---

## ১০. Security ও Non-functional

- HTTPS বাধ্যতামূলক; production-এ `APP_DEBUG=false`; `.env` কখনো Git-এ নয়।
- Password hashing (bcrypt/argon), login rate limiting, CSRF, XSS escaping, Eloquent/parameterized query।
- Score, Wallet, Refund, Finance — সব DB transaction + row lock-এ।
- Offline-এ Score/Payment final নয়; server validation ছাড়া commit নয়।
- Daily DB backup + retention + restore test।
- Performance: Live score update < ১ সেকেন্ড (Pusher), page load mobile 3G-তে < ৩ সেকেন্ড।
- Mobile, Tablet, Desktop-এ ব্যবহারযোগ্য; Manager-এর point entry = এক ট্যাপ।

---

## ১১. Roadmap

প্রতিটি Phase শেষে: Demo + automated test + আপনার লিখিত acceptance।

| Phase | কাজ | Deliverable |
|---|---|---|
| **0. Discovery** | এই ডকুমেন্ট চূড়ান্ত, ERD, state diagram, wireframe, permission matrix | অনুমোদিত SRS + ERD |
| **1. Foundation** | Laravel setup, auth, role/permission, profile, settings, audit log, বাংলা UI shell, PWA, cPanel deploy pipeline | Login + Role access, live site-এ চলমান |
| **2. Wallet** | Ledger, top-up request/verify, adjustment, free play grant | Wallet module |
| **3. Match Engine** | Queue, fair rotation, booking + fee deduction, matchmaking, lifecycle, one-court lock | Queue & Match |
| **4. Scoring & Rating** | Live scoring pad, realtime, undo/correction, MR/PR, leaderboard, stats | Realtime scoring |
| **5. Finance** | Accounts, income/expense, funds, loan, refund, liability, reports | Finance module |
| **6. Tournament** | Registration, fixture generator, standings, scoring integration | Tournament |
| **7. Operations** | Inventory, maintenance mode, notices, notifications, achievements | Operations |
| **8. QA / Launch** | Security review, UAT/pilot, backup-restore, user guide | Production release |

> নোট: মূল SRS-এ Finance Phase 4-এ ছিল। আমি **Wallet-কে Match Engine-এর আগে** এনেছি, কারণ Booking-এর সময়ই Wallet deduction লাগে।

---

## ১২. খোলা প্রশ্ন / অনুমোদন প্রয়োজন

### ১২.১ মূল SRS Section 18-এর প্রস্তাবিত ডিফল্ট

| # | বিষয় | প্রস্তাবিত ডিফল্ট |
|---|---|---|
| 1 | Insufficient Wallet | Balance কম হলে booking নয়; আগে top-up |
| 2 | নতুন সদস্যের Rating | Unrated; matchmaking-এ ক্লাবের median PR baseline |
| 3 | Substitution | শুধু Admin/বিশেষ permission; original ও substitute-এর অংশগ্রহণ আলাদা; Rating-এ শুধু যিনি পুরো ম্যাচ খেলেছেন |
| 4 | Abandoned Match | Rating-এ নয়; fee/refund Admin সিদ্ধান্ত |
| 5 | No-show | Admin-নির্ধারিত grace period; strike/fee/refund policy |
| 6 | Cancellation | Ready হওয়ার আগে নিজে cancel; পরে Manager/Admin |
| 7 | Refund | প্রতিটি ক্ষেত্রে Admin; স্বয়ংক্রিয় নয় |
| 8 | Tournament Entry Fee | Wallet থেকে কাটবে কি না — Settings-এ |
| 9 | Tournament Team | প্রতি দল ২ জন; Captain নিবন্ধন, partner confirm |
| 10 | Deuce | Admin: on/off, margin, max points |
| 11 | Rating Denominator | সব Game-এ দুই দলের মোট পয়েন্ট |
| 12 | সমান Rating | Shared Rank |
| 13 | একাধিক Waiting Booking | সর্বোচ্চ একটি active |
| 14 | Free Play Scope | নির্দিষ্ট member অথবা slot/match; expiry ঐচ্ছিক |

### ১২.২ নতুন প্রশ্ন (Developer হিসেবে আমার)

| # | প্রশ্ন | আমার সুপারিশ |
|---|---|---|
| Q1 | Booking মডেল: সদস্যরা কি **একটি সাধারণ Queue-তে** যোগ দেবেন আর সিস্টেম ৪ জন করে Group বানাবে, নাকি নির্দিষ্ট "Open Match" বেছে নিয়ে যোগ দেবেন? | **সাধারণ Queue** — FIFO + Fair Rotation কেবল এভাবেই ঠিকভাবে কাজ করে |
| Q2 | ৳৩০ কখন কাটা হবে — Queue-তে যোগ দেওয়ার সময়, নাকি ম্যাচ **Start** হওয়ার সময়? | **Start-এর সময় কাটা**, Queue-তে যোগ দিতে শুধু balance ≥ ৳৩০ লাগবে। এতে cancel করলে refund ঝামেলা থাকে না (Refund শুধু Admin-এর হাতে বলে এটি গুরুত্বপূর্ণ) |
| Q3 | Registration: সদস্য নিজে Register করে Admin approval, নাকি শুধু Admin সদস্য যোগ করবেন? Login ফোন নম্বর নাকি ইমেইল দিয়ে? | নিজে Register + Admin approval; **ফোন নম্বর + পাসওয়ার্ড** |
| Q4 | Hosting: cPanel-এ SSH, Composer, Cron আছে কি? PHP কোন version? | SSH + PHP ≥ 8.2 থাকলে সবচেয়ে ভালো |
| Q5 | Live score-এর জন্য Pusher (free tier: ২০০ concurrent connection, দিনে ২ লাখ message — একটি ক্লাবের জন্য যথেষ্ট) ব্যবহার করবো? | হ্যাঁ, Pusher; না চাইলে polling |
| Q6 | Brand: লোগো/রং আছে? "ChapDe" বাংলায় কীভাবে লেখা হবে (চাপদে?) | না থাকলে আমি একটি সবুজ-ভিত্তিক স্পোর্টি থিম বানাবো |
| Q7 | Fair Rotation-এ "সেশন" মানে কী — এক দিন? | হ্যাঁ, দৈনিক সেশন (রাত ১২টায় reset) |

---

## ১৩. Acceptance Criteria (UAT)

- [ ] একটি Match-এ সর্বোচ্চ ৪ জন ও ঠিক ২টি দল।
- [ ] একই Member duplicate active booking করতে পারেন না।
- [ ] এক কোর্টে একাধিক In Progress হয় না — concurrent Start request-এও নয়।
- [ ] ৪ জন হলে Queue/Fair Rotation/Matchmaking প্রত্যাশিতভাবে কাজ করে।
- [ ] Manual Team Override-এ কারণ ও Audit Log।
- [ ] প্রতি Point Event-এ Team ও Individual Score একসাথে update।
- [ ] Individual যোগফল ≠ Total হলে Match Complete হয় না।
- [ ] Undo/Correction-এ পুরোনো Event অক্ষত; Rating পুনর্গণনা।
- [ ] Regular ও Tournament ম্যাচ একই Overall Rating-এ।
- [ ] Cancelled/Abandoned ম্যাচ Rating-এ নয়।
- [ ] < ৫ eligible ম্যাচে Qualified Leaderboard-এ নেই।
- [ ] Wallet Deposit/Deduction/Refund/Adjustment Ledger-এ সঠিক।
- [ ] Wallet Balance সরাসরি Edit করা যায় না।
- [ ] Free Play শুধু Admin; fee ও deduction শূন্য।
- [ ] Refund Admin approval ছাড়া হয় না।
- [ ] Duplicate Payment/Refund post করা যায় না।
- [ ] Income, Expense, Wallet Liability, Account Balance আলাদা ও সঠিক।
- [ ] Manager permission Backend-এ কার্যকর।
- [ ] Mobile, Tablet, Desktop-এ UI ব্যবহারযোগ্য।
- [ ] Backup থেকে Restore সফল।
- [ ] PDF/Excel Report filter অনুযায়ী সঠিক।
- [ ] Offline-এ Score/Payment final হয় না।
- [ ] সব গুরুত্বপূর্ণ action Audit Log-এ।

---

### Developer নিয়ম 🔒
অনুমোদন ছাড়া **Rating Formula, Wallet Accounting, Free Play Authority, Queue Priority, Match Rules** পরিবর্তন করা যাবে না। যেকোনো পরিবর্তন = Change Request + অনুমোদন + Audit Log।
