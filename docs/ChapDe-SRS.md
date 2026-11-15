# ChapDe – Badminton Club Management System

> **সংস্করণ:** ২.২ (মূল SRS v1.0 থেকে পুনর্বিন্যস্ত; ১৫ নভেম্বর Owner-এর অনুমোদনসহ) · **তারিখ:** ১৫ নভেম্বর ২০২৬
> **Live site:** https://badminton.icardbangladesh.com
> **অবস্থা:** ✅ Owner সব প্রস্তাবিত ডিফল্ট অনুমোদন করেছেন (১৫ নভেম্বর ২০২৬)। Login হবে **PIN** দিয়ে। বাকি শুধু hosting-সংক্রান্ত তথ্য – [অংশ ১২](#১২-খোলা-প্রশ্ন--অনুমোদন-প্রয়োজন) দেখুন।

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

**ChapDe** একটি mobile-first ওয়েব অ্যাপ (PWA) যা একটি ফিজিক্যাল ব্যাডমিন্টন কোর্টের পুরো ক্লাব পরিচালনা করবে – খাতা, Spreadsheet আর মেসেজ-নির্ভর অপারেশনের বদলে।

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

### ২.১ প্রথম সংস্করণ (v1) – ✅ নিশ্চিত

| বিষয় | সিদ্ধান্ত |
|---|---|
| কোর্ট | একটি |
| ম্যাচ | শুধু ডাবলস – ২ বনাম ২, প্রতি ম্যাচে ৪ জন |
| বুকিং | Match-based (Time-slot নয়); সদস্য নিজের জন্য একটি Player Slot বুক করেন |
| Concurrency | এক সময়ে সর্বোচ্চ একটি `In Progress` ম্যাচ |
| Wallet | সব সদস্যের জন্য বাধ্যতামূলক |
| Match Fee | ৳৩০ / খেলোয়াড় / ম্যাচ (Settings থেকে পরিবর্তনযোগ্য, প্রতি ম্যাচে snapshot) |
| Client | Responsive mobile-first web app, PWA installable |
| Offline | শুধু আগে দেখা তথ্যের cache; Offline-এ Score/Payment finalize হবে না |
| ভাষা | বাংলা UI; পরে ইংরেজি localization সম্ভব (শুরু থেকেই translation file ব্যবহার করবো) |
| Notification | In-app + **Web Push** (v1-এ অন্তর্ভুক্ত ✅) + shareable text/link |

### ২.২ Branding, Design ও Text ✅
- **অ্যাপের নাম (ইংরেজি ও বাংলা), ট্যাগলাইন ও লোগো Admin নিজে পরিবর্তন করতে পারবেন** (Settings)। PWA manifest-এ সাথে সাথে বদলাবে।
- **অ্যাপের সব বাংলা লেখা Admin কাস্টমাইজ করতে পারবেন** (Texts screen)। ডিফল্ট লেখা `lang/bn/*.php`-এ, পরিবর্তন database-এ; খালি রাখলে ডিফল্টে ফেরে।
- **ডিজাইন:** আধুনিক ও minimal। রং শুধু **Yellow `#FFD300`, Black `#000000`, White `#FFFFFF`** (প্রয়োজনে কালোর হালকা স্বচ্ছ শেড)।
- **আইকন:** Lucide icon set + নিজস্ব শাটলকক আইকন। **অ্যানিমেশন:** পেজ ও কার্ডের fade/stagger, PIN keypad-এর press/shake, toast, bottom-sheet modal, সংখ্যার count-up। যাঁরা "reduce motion" চালু রাখেন তাঁদের জন্য অ্যানিমেশন বন্ধ থাকে।
- ফন্ট: **Hind Siliguri (Fixed by Fahim)** – ওয়েব ও PDF দুই জায়গাতেই, self-hosted (অফলাইনেও কাজ করে)।

### ২.৩ v1-এর বাইরে (আলাদা Scope/Budget)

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
| `member.approve` · `member.reset_pin` | সদস্য অনুমোদন · PIN reset |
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

### ৪.১ Member, Login ও Profile
- সদস্য নিজে Register করবেন → Admin approval → Active। ✅
- **Login = মোবাইল নম্বর + PIN** ✅ (পাসওয়ার্ড নয়):
  - Member: ৪ বা ৬ ডিজিটের PIN – Register-এর সময় নিজে বেছে নেবেন।
  - Admin/Manager: **বাধ্যতামূলক ৬ ডিজিট** (টাকা ও score তাদের হাতে)।
  - দুর্বল PIN নিষেধ: `1234`, `0000`, `1111`, `123456`, মোবাইল নম্বরের শেষ ডিজিট ইত্যাদি।
  - PIN bcrypt hash করে রাখা হবে, কখনো plain text নয়।
  - ৫ বার ভুল PIN → ১৫ মিনিট lock; বারবার হলে account lock, Admin unlock করবেন। IP-ভিত্তিক rate limit-ও থাকবে।
  - "এই ডিভাইস মনে রাখো" – ৯০ দিন login থাকবে, তাই রোজ PIN দিতে হবে না।
  - **PIN ভুলে গেলে:** SMS নেই, তাই Admin/Manager (`member.reset_pin`) সদস্যকে যাচাই করে একটি অস্থায়ী PIN দেবেন; প্রথম login-এ নতুন PIN সেট করতে হবে। Audit Log-এ থাকবে।
  - Wallet top-up request বা টাকা-সংক্রান্ত কাজে PIN আবার চাওয়া হবে না (session-এ থাকলেই চলবে); তবে Admin-এর refund/adjustment-এর আগে PIN পুনরায় নিশ্চিত করতে হবে।
- Profile: নাম, ফোন, ছবি, playing hand (ঐচ্ছিক), যোগদানের তারিখ, status (Pending / Active / Suspended / Left)।
- প্রতিটি Active member-এর জন্য স্বয়ংক্রিয়ভাবে একটি Wallet তৈরি হবে।

### ৪.২ Booking ও Queue 🔒
- ✅ **মডেল: একটি সাধারণ Queue।** সদস্য "কিউতে যোগ দিন" চাপলে নিজের জন্য একটি Player Slot বুক হয়; সিস্টেম Fair Rotation অনুযায়ী ৪ জন করে পরবর্তী Match তৈরি করে। একটি Match = একটি Booking Unit (৪ slot)।
- ✅ **Fee কাটার সময়:** Queue-তে যোগ দিতে Wallet balance ≥ ফি লাগবে (টাকা কাটা হয় না)। **ম্যাচ Start হওয়ার মুহূর্তে** চারজনের ফি একই transaction-এ কাটা হবে। তাই Start-এর আগে cancel করলে refund লাগে না।
- Start-এর সময় কারও balance কম থাকলে (যেমন Admin adjustment-এর পর) তাকে বাদ দিয়ে Queue-এর পরবর্তী জন আসবেন।
- কোর্ট খালি হওয়ার আগেই সিস্টেম **একটি Next Match** আগাম তৈরি করে রাখবে, যাতে খেলোয়াড়রা প্রস্তুত হতে পারেন। Queue-তে প্রত্যেকে আনুমানিক অপেক্ষার সময় দেখবেন।
- **একজন সদস্যের একই সময়ে সর্বোচ্চ একটি active booking/queue entry।** (DB unique constraint + service check)
- Queue = **FIFO + Fair Rotation** – সদ্য খেলা সদস্যের চেয়ে অপেক্ষমাণ সদস্য অগ্রাধিকার পাবেন। (Algorithm: [৫.১](#৫১-queue--fair-rotation))
- চারজনের বেশি অপেক্ষমাণ থাকলে Fair Rotation অনুযায়ী পরবর্তী Group; প্রথম চারজনকে বারবার নয়।
- সদস্য নিজের Queue Position ও পরবর্তী ম্যাচের অবস্থা দেখতে পারবেন।
- Admin/`queue.edit` Manager override করতে পারবেন – **কারণ বাধ্যতামূলক + Audit Log।**
- Booking record-এ থাকবে: member, match, slot status, **fee snapshot**, created time, wallet transaction reference।
- Match Start ও চারজনের Wallet deduction **একই DB transaction-এ**; ব্যর্থ হলে সব rollback। একাধিক ডিভাইস/Manager একসাথে চাপলেও double deduction হবে না।
- Maintenance Mode চালু থাকলে নতুন Booking বন্ধ।

### ৪.৩ Matchmaking
- চারজন হলে সিস্টেম সম্ভাব্য ৩টি 2-vs-2 বিভাজনের মধ্যে **Team Average Rating-এর পার্থক্য সবচেয়ে কম** এমনটি প্রস্তাব করবে। ✅
- Admin/`match.team_override` Manager Manual Override করতে পারবেন – আগের/পরের দল, কারণ, ব্যবহারকারী, সময় সংরক্ষণ। ✅
- ম্যাচ শুরুর পর দল পরিবর্তন: বিশেষ permission + Audit Log।

### ৪.৪ Live Scoring 🔒
- Score দেবেন Admin বা `score.edit` Manager।
- **প্রতি পয়েন্টে এক ট্যাপ:** কোন খেলোয়াড় credit পাবেন তা বাছাই করলেই → তার Team Score +1 এবং তার Individual Score +1 একসাথে।
- Score Event সংরক্ষণ: `match_id, game_id, team_id, credited_player_id, sequence, timestamp, created_by` – **append-only**।
- WebSocket/Broadcasting দিয়ে সব দর্শকের স্কোর রিফ্রেশ ছাড়া আপডেট।
- **Undo/Correction:** পুরোনো Event মুছবে না; reversal event তৈরি হবে। কারণ, before/after, actor, timestamp Audit Log-এ।
- **Admin-configurable rules:** Points per Game, Best of 1/3, Deuce On/Off, Winning Margin, Maximum Points (cap)। ম্যাচ তৈরির সময় **rules snapshot**; চলমান ম্যাচে বদলাবে না।
- **Complete-এর শর্ত:** ৪ জনের Individual Score-এর যোগফল = সব Game-এ দুই দলের মোট পয়েন্ট। না মিললে Complete হবে না।
- UI-তে স্পষ্ট লেখা থাকবে: *"Individual Credit ক্লাবের অভ্যন্তরীণ Contribution Metric; এটি BWF-এর আনুষ্ঠানিক পরিসংখ্যান নয়।"*
- Completed ম্যাচের correction: Admin বা `score.correct_completed`; কারণ বাধ্যতামূলক; MR/PR পুনর্গণনা।

### ৪.৫ Rating ও Leaderboard 🔒
- নাম: **Individual Contribution Rating (ICR)** – যাতে কেউ একে official skill ranking না ভাবেন।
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
- **Immutable Ledger** – Balance সরাসরি Edit করা যাবে না। Transaction type:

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
- **Refund:** প্রতিটি ক্ষেত্রে Admin সিদ্ধান্ত – হবে কি না, কত, Wallet-এ নাকি বাইরে। স্বয়ংক্রিয় refund নয়। ✅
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
| Payment Accounts | Cash, Bank, bKash, Nagad – প্রতিটি আলাদা account |

প্রতি এন্ট্রিতে: date, category, amount, account, reference, note, receipt attachment, created_by, approved_by। **Delete নয় – reversal।** টাকা সবসময় `DECIMAL(12,2)`।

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

সাধারণ Queue মডেলে Regular ম্যাচ সরাসরি **Full** অবস্থায় তৈরি হয় (Queue থেকে ৪ জন নিয়ে)। `Open/Waiting` শুধু তখন লাগবে যখন Manager হাতে খালি ম্যাচ তৈরি করেন (যেমন Tournament বা বিশেষ ম্যাচ)।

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
2. System Wallet Balance (≥ ফি) ও eligibility যাচাই করে; Queue entry তৈরি হয়।
3. ৪ জন হলে → Full → Fair Rotation অনুযায়ী Group।
4. Balanced team প্রস্তাব → Manager প্রয়োজনে override → Ready।
5. কোর্ট খালি হলে Start → In Progress – **একই transaction-এ চারজনের ফি কাটা** (atomic check: অন্য কোনো In Progress নেই – দুই Manager একসাথে চাপলেও একজনই সফল)।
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
    B[Match Start] -->|একই DB transaction| F[Match Fee −]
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
- টাকা `DECIMAL(12,2)` – কখনো FLOAT নয়।
- Unique: `(match_id, user_id)` in `match_players`; একজনের একটির বেশি active `queue_entries` নয়।
- এক কোর্টে একটির বেশি `in_progress` নয় – `SELECT … FOR UPDATE` lock + generated column-এর উপর unique index।
- `score_events` ও `wallet_transactions`-এ idempotency key (unique)।
- `matches`-এ `fee_snapshot` ও `rules_snapshot` (JSON)।
- Score/Financial data-তে soft/hard delete নিষিদ্ধ – শুধু reversal।
- Audit log: actor, action, entity, before/after, reason, timestamp, IP/device।

---

## ৮. Screen ও Navigation

Mobile-first; নিচে Bottom Navigation (Member): **হোম · কিউ · লাইভ · লিডারবোর্ড · ওয়ালেট**

| Screen | কে | প্রধান কনটেন্ট |
|---|---|---|
| Login / Register | সবাই | মোবাইল নম্বর + PIN (বড় সংখ্যার keypad), registration → approval |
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

### ৯.১ Hosting পর্যবেক্ষণ (mukhedao.com, একই hosting)

| বিষয় | যা পাওয়া গেছে | ChapDe-এর জন্য অর্থ |
|---|---|---|
| Web server | **LiteSpeed** (HTTP/2 + HTTP/3), HSTS | Laravel ভালো চলে; `.htaccess` সমর্থিত |
| Backend | **Framework ছাড়া plain PHP** (`index.php`, `manifest.php`, `api/*.php`), PHP native session | PHP আছে; version ও extension cPanel-এ যাচাই করতে হবে |
| Frontend | Vanilla JS + নিজস্ব CSS, Google Fonts, Leaflet map | কোনো build tool ছাড়াই deploy হয় |
| বাংলা | নিজস্ব `i18n-bn.js` | ChapDe-তে Laravel `lang/bn` |
| PWA | `manifest.php` + `sw.js` (শুধু push, cache নেই) | একই ধরনের PWA সম্ভব |
| Notification | **Web Push (VAPID)** – `api/push.php` | একই hosting-এ Web Push কাজ করে → ChapDe-তেও বিনামূল্যে push notification দেওয়া যাবে |
| Realtime | WebSocket নেই; ৮–২০ সেকেন্ড পরপর **polling** | Shared hosting-এ long-running WebSocket চালানো যায় না – নিশ্চিত |
| Login | মোবাইল নম্বর + PIN (`pinSet`) | ChapDe-র PIN login-এর সাথে মিল |

**badminton.icardbangladesh.com** এখনো DNS-এ নেই – cPanel-এ subdomain তৈরি করতে হবে।

### ৯.২ Framework সিদ্ধান্ত: Laravel কেন

| বিকল্প | সুবিধা | অসুবিধা | রায় |
|---|---|---|---|
| **Laravel 12** | Migration, DB transaction/lock, Policy-ভিত্তিক permission, Queue, Scheduler, Test (Pest), বড় ecosystem; একজন নতুন developer সহজে বুঝবেন | Composer/build লাগে; shared hosting-এ deploy setup একবার করতে হয় | ✅ **সুপারিশ** |
| Plain PHP (mukhedao-র মতো) | সবচেয়ে হালকা, build নেই | Wallet ledger, audit, permission, concurrency, test – সব নিজে লিখতে হবে; bug-এর ঝুঁকি বেশি | ✗ এই অ্যাপের হিসাব-নিকাশের জন্য ঝুঁকিপূর্ণ |
| Node.js (Next/Nest) + WebSocket | আসল realtime | cPanel shared hosting-এ Node daemon সাধারণত চলে না বা সীমিত; SRS-এ Laravel নির্ধারিত | ✗ |
| WordPress/plugin | দ্রুত শুরু | এই ধরনের custom ledger/queue logic-এর জন্য উপযুক্ত নয় | ✗ |

এই অ্যাপের মূল ঝুঁকি টাকা ও score-এর নির্ভুলতা। Laravel-এ `DB::transaction()` + `lockForUpdate()` + automated test দিয়ে সেটা নিরাপদে করা যায়। তাই **Laravel-ই থাকছে।**

### ৯.৩ Stack

| Layer | সিদ্ধান্ত |
|---|---|
| Backend | **Laravel 12**, PHP ≥ 8.2 (8.3 পছন্দনীয়); business logic `app/Actions` ও `app/Domain`-এ |
| Database | MySQL 8 / MariaDB 10.6+ (InnoDB, `utf8mb4`) |
| Frontend | **Blade + Livewire 3 + Alpine.js + Tailwind CSS 4** |
| Realtime (Live score) | **Static JSON snapshot + দ্রুত polling:** প্রতিটি পয়েন্টে server `public/live/court-1.json` লিখবে; দর্শকরা ১.৫ সেকেন্ড পরপর ফাইলটি আনবে। LiteSpeed static ফাইল PHP ছাড়াই দেয়, তাই ১০০ দর্শকেও hosting-এর উপর চাপ প্রায় শূন্য, বাইরের কোনো service লাগে না। পরে চাইলে Pusher যোগ করা যাবে (Broadcasting interface একই থাকবে)। |
| Notification | In-app (v1) + **Web Push (VAPID)** – বিনামূল্যে; mukhedao-তে একই hosting-এ প্রমাণিত (`minishlink/web-push`) |
| Auth | মোবাইল + PIN, নিজস্ব guard; `spatie/laravel-permission` |
| Audit | `spatie/laravel-activitylog` + নিজস্ব financial/score audit |
| PDF | **mPDF** – বাংলা যুক্তাক্ষর ঠিকভাবে render করে (dompdf বাংলা যুক্তাক্ষর ভেঙে ফেলে) |
| Excel | `maatwebsite/excel` |
| PWA | Manifest + Service Worker (read-only cache + push) |
| Queue / Scheduler | `database` queue driver; cPanel Cron প্রতি মিনিটে `schedule:run` (এটাই queue worker চালাবে, কোনো daemon লাগবে না) |
| Timezone / Locale | `Asia/Dhaka`; বাংলা সংখ্যা ও তারিখ (৳৩০, ১৫ নভেম্বর) |
| Test | Pest – concurrency, wallet, score, rating, refund |
| CI/CD | **GitHub Actions:** test → `composer install --no-dev` + `npm run build` → SSH/rsync (না থাকলে FTP) দিয়ে cPanel-এ deploy → `migrate --force` + cache |

**Server-এ ফোল্ডার কাঠামো (প্রস্তাবিত):**
```
/home/dctxyyca/chapde/                          ← Laravel app (web root-এর বাইরে)
/home/dctxyyca/badminton.icardbangladesh.com/   ← subdomain-এর Document Root (public ফাইল deploy হয়)
```

**কোড কাঠামো:**
```
app/
  Actions/        Queue/JoinQueue, Match/StartMatch, Scoring/RecordPoint, Wallet/PostTransaction …
  Domain/         Matchmaking/TeamBalancer, Queue/FairRotation, Rating/RatingCalculator
  Enums/          MatchStatus, TransactionType, …
  Livewire/       Member/*, Manager/*, Admin/*
  Models/
  Policies/
lang/bn/          সব UI টেক্সট
```

### ৯.৪ Server Setup Checklist (একবার করতে হবে)
- [x] cPanel-এ subdomain `badminton.icardbangladesh.com` → Document Root `/home/dctxyyca/badminton.icardbangladesh.com`
- [ ] AutoSSL / Let's Encrypt চালু
- [ ] PHP 8.2+ নির্বাচন; extension: `pdo_mysql, mbstring, openssl, bcmath, intl, gd, zip, fileinfo, curl, tokenizer, xml, ctype, sodium`
- [ ] MySQL database + user তৈরি
- [ ] SSH access (না থাকলে FTP account) – GitHub Actions secret হিসেবে
- [ ] Cron: `* * * * * cd ~/chapde && php artisan schedule:run >> /dev/null 2>&1`
- [ ] Daily DB backup (Laravel scheduler + cPanel/JetBackup)

## ১০. Security ও Non-functional

- HTTPS বাধ্যতামূলক; production-এ `APP_DEBUG=false`; `.env` কখনো Git-এ নয়।
- Password hashing (bcrypt/argon), login rate limiting, CSRF, XSS escaping, Eloquent/parameterized query।
- Score, Wallet, Refund, Finance – সব DB transaction + row lock-এ।
- Offline-এ Score/Payment final নয়; server validation ছাড়া commit নয়।
- Daily DB backup + retention + restore test।
- Performance: Live score দর্শকের কাছে ≤ ২ সেকেন্ডে (Manager-এর নিজের স্ক্রিনে সাথে সাথে), page load mobile 3G-তে < ৩ সেকেন্ড।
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

### ১১.১ বাস্তবায়ন অবস্থা (১৫ নভেম্বর ২০২৬)

Owner-এর নির্দেশে সব module প্রথম সংস্করণেই তৈরি হয়েছে; live deploy পরে হবে।

| Module | অবস্থা |
|---|---|
| Foundation – PIN login, Role/Permission, Branding, Text editor, Audit, PWA | ✅ |
| Wallet – Immutable ledger, Top-up request/verify, Cash deposit, Adjustment, Refund, Free Play | ✅ |
| Queue & Match – Fair rotation, Matchmaking (D), Start-এ fee কাটা, One-court lock, No-show replace, Cancel/Abandon | ✅ |
| Live Scoring – এক ট্যাপে point, Undo/Correction (append-only), Static JSON live feed, TV mode | ✅ |
| Rating & Leaderboard – MR/PR, Qualified/Overall, Shared rank, Player stats, Partner/H2H, Achievements | ✅ |
| Tournament – Registration + partner confirm, Knockout (bye), League, Group+Knockout, Standings, Walkover | ✅ |
| Finance – Accounts, Income/Expense, Transfer, Funds, Loans, Reversal, Wallet liability | ✅ |
| Reports – ৭টি রিপোর্ট, PDF (Hind Siliguri) ও Excel | ✅ |
| Operations – Inventory (low stock), Maintenance mode/records, Notices (pin/expiry/share) | ✅ |
| Notifications – In-app + Web Push (VAPID) | ✅ |
| Automated tests | ✅ ৬৮টি |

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
| 8 | Tournament Entry Fee | Wallet থেকে কাটবে কি না – Settings-এ |
| 9 | Tournament Team | প্রতি দল ২ জন; Captain নিবন্ধন, partner confirm |
| 10 | Deuce | Admin: on/off, margin, max points |
| 11 | Rating Denominator | সব Game-এ দুই দলের মোট পয়েন্ট |
| 12 | সমান Rating | Shared Rank |
| 13 | একাধিক Waiting Booking | সর্বোচ্চ একটি active |
| 14 | Free Play Scope | নির্দিষ্ট member অথবা slot/match; expiry ঐচ্ছিক |

> ✅ ওপরের ১৪টি ডিফল্টই Owner অনুমোদন করেছেন (১৫ নভেম্বর ২০২৬) এবং এখন থেকে Business Rule হিসেবে locked।

### ১২.২ Developer-এর প্রশ্ন – সিদ্ধান্ত

| # | প্রশ্ন | সিদ্ধান্ত |
|---|---|---|
| Q1 | Booking মডেল | ✅ সাধারণ Queue; সিস্টেম ৪ জন করে Group বানাবে |
| Q2 | ফি কখন কাটা হবে | ✅ Queue-তে যোগে শুধু balance check; **ম্যাচ Start-এ কাটা** |
| Q3 | Registration / Login | ✅ নিজে Register + Admin approval; **মোবাইল + ৪/৬ ডিজিট PIN** |
| Q5 | Realtime | ✅ Static JSON polling (বিনামূল্যে, hosting-বান্ধব); Pusher পরে ঐচ্ছিক |
| Q6 | Brand | ✅ সবুজ-ভিত্তিক স্পোর্টি থিম, বাংলা নাম "চাপদে" |
| Q7 | Fair Rotation সেশন | ✅ দৈনিক (রাত ১২টায় reset) |

### ১২.৩ Hosting – সিদ্ধান্ত

| # | বিষয় | উত্তর |
|---|---|---|
| H1 | PHP version | ✅ 8.2 |
| H2 | SSH | ✅ আছে → GitHub Actions + SSH/rsync deploy |
| H3 | Subdomain / DB | ✅ Document Root `/home/dctxyyca/badminton.icardbangladesh.com`, DB `dctxyyca_badminton` |
| H4 | Deploy credentials | GitHub Secrets-এ – দেখুন [DEPLOY.md](DEPLOY.md) |
| H5 | Scope | ✅ **সব module প্রথম সংস্করণেই** (Web Push সহ); phase অনুযায়ী ধাপে ধাপে live হবে |

---

## ১৩. Acceptance Criteria (UAT)

- [ ] একটি Match-এ সর্বোচ্চ ৪ জন ও ঠিক ২টি দল।
- [ ] একই Member duplicate active booking করতে পারেন না।
- [ ] এক কোর্টে একাধিক In Progress হয় না – concurrent Start request-এও নয়।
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
