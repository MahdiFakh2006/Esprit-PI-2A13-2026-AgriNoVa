<p align="center">
  <img src="agrinova/assets/img/logo-agrinova.svg" alt="AgriNoVa logo" width="96">
</p>

<h1 align="center">AgriNoVa</h1>
<p align="center"><b>Smarter farming, together.</b><br>
One web platform for Tunisian farmers, sellers and olive-tree sponsors: AI crop diagnosis, a marketplace,
equipment rental, training, support and tree sponsorship, all behind one account.</p>

<p align="center">
  <img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white">
  <img alt="Architecture" src="https://img.shields.io/badge/architecture-MVC-0F5132">
  <img alt="AI" src="https://img.shields.io/badge/AI-Google%20Gemini-86E3CE">
  <img alt="Esprit" src="https://img.shields.io/badge/Esprit-Projet%20Web%202A%20%C2%B7%202026--2027-0B2A1C">
</p>

<p align="center"><img src="docs/screenshots/home.jpg" alt="AgriNoVa home page" width="860"></p>

---

## Table of contents
- [The problem](#the-problem)
- [One farmer, seven modules](#one-farmer-seven-modules)
- [Modules and team](#modules-and-team)
- [Screenshots](#screenshots)
- [Tech stack](#tech-stack)
- [Architecture](#architecture)
- [Security](#security)
- [Getting started](#getting-started)
- [Test accounts](#test-accounts)
- [Working without the internet](#working-without-the-internet)
- [Git workflow](#git-workflow)
- [Academic context](#academic-context)

## The problem
In Tunisia, small farmers lose part of their harvest to plant diseases, struggle to sell their products,
and rarely have access to modern equipment, which is too expensive to buy for a few days of use a year.
Advice, equipment, training and support are spread across different places.

AgriNoVa brings them together on one platform, with **one login, one layout and one database** for all seven modules.

## One farmer, seven modules
The modules are not separate apps: each one hands data over to the next.
Karim, an olive farmer, goes through the whole platform:

1. **M1:** he creates a farmer account, confirms his e-mail with a one-time code, and can then sign in with his face and a secret gesture.
2. **M3:** he photographs a sick olive leaf; Google Gemini identifies **sooty mould** (64 % confidence, 23.6 % of the leaf affected) and suggests a treatment.
3. **M4:** the rental module reads that diagnosis and recommends a **spraying drone** to treat it, with its availability calendar.
4. **M2:** in the marketplace, he buys equipment, pays online, and receives an SMS and a **PDF invoice**; product pages are translated into Arabic and English.
5. **M6:** the training assistant knows his level and his last diagnosis, and suggests the right course; once his attendance is confirmed, he downloads a **PDF certificate**.
6. **M5:** when a sensor stays silent, he opens a support ticket; the admin gets an AI summary, the customer's mood, a suggested priority and a draft reply.
7. **M7:** a sponsor in Tunis adopts one of his olive trees on a real map of Tunisia, coloured by the oil yield the AI predicts per dinar.

## Modules and team

| Module | Owner | Main features | Advanced features | Entities (join) |
|---|---|---|---|---|
| **M1 · Users** | [Mohamed Moalla](https://github.com/MedMoalla) (project lead) | Sign-up by role (farmer, seller, sponsor), login, profile, admin CRUD of accounts, roles and blocking | E-mail verification code, password reset, **face + gesture biometric login**, brute-force lock | Role ↔ Utilisateur |
| **M2 · Marketplace** | [Eya Hammami](https://github.com/eya617) | Catalogue, product page, comparison, favourites, cart, orders, seller products | Online payment (simulated), **PDF invoices**, **SMS** (Twilio), promotions, reviews, smart stock alerts, **AI translation** FR / AR / EN | Categorie ↔ Produit |
| **M3 · AI diagnosis** | [Mohamed Moalla](https://github.com/MedMoalla) | Leaf photo upload by crop, result page, history, disease catalogue | **Google Gemini vision**, colour-analysis fallback, expert correction, disease statistics, disease proposals | Maladie ↔ Analyse |
| **M4 · Equipment rental** | [Mahdi Dhaouadi](https://github.com/MahdiDhaouadi) | Equipment catalogue, availability calendar, bookings, seller approval | **Gemini recommendation** based on the M3 diagnosis (local scoring offline), buy-or-rent simulator, demand forecast, tiered pricing | Equipement ↔ Reservation |
| **M5 · Support** | [Tasnim Trimich](https://github.com/tassnim557) | Tickets by category, chat with the admin, FAQ, notifications bell | **AI analysis** (summary, sentiment, priority, draft reply), FR ↔ AR translation, SLA deadlines, PDF export, satisfaction ratings, statistics | Reclamation ↔ Reponse |
| **M6 · Training** | [Mahdi Fakhfakh](https://github.com/MahdiFakh2006) | Training sessions, registration, monthly calendar, .ics export, attendance sheet, reviews | **Built-in AI assistant** (intent detection, course scoring, extractive summaries), **PDF certificate** after confirmed attendance | Formation ↔ Inscription |
| **M7 · Adopt an olive tree** | [Amine Kochbati](https://github.com/mnkchbt-spec) | Tree listing, sponsorship, tree journal, admin validation | **Real map** (MapTiler) coloured by predicted oil per dinar, **AI harvest forecast**, recommended zone, investment calculator | Arbre ↔ Parrainage |

Every module has a **Front Office** (users) and a **Back Office** (administration), and all PDFs
(invoices, support tickets, certificates) share one design system.
Detailed documentation for each module is in [`agrinova/docs/modules/`](agrinova/docs/modules) (in French).

## Screenshots

| | |
|---|---|
| <img src="docs/screenshots/register.jpg" alt="Sign-up with role cards"><br>**M1:** sign-up with role cards | <img src="docs/screenshots/dashboard.jpg" alt="Farmer personal space"><br>**M1:** the farmer's personal space |
| <img src="docs/screenshots/result.jpg" alt="AI diagnosis result"><br>**M3:** AI diagnosis result | <img src="docs/screenshots/reco.jpg" alt="Equipment recommended from the diagnosis"><br>**M4:** equipment recommended from the diagnosis |
| <img src="docs/screenshots/product.jpg" alt="Product page translated into English"><br>**M2:** product page translated by AI | <img src="docs/screenshots/chatbot.jpg" alt="Training assistant"><br>**M6:** the training assistant |
| <img src="docs/screenshots/adminai.jpg" alt="AI analysis of a support ticket"><br>**M5:** AI analysis of a support ticket | <img src="docs/screenshots/map.jpg" alt="Olive tree map"><br>**M7:** smart map of olive trees |
| <img src="docs/screenshots/calendar.jpg" alt="Rental availability calendar"><br>**M4:** availability calendar | <img src="docs/screenshots/admindash.jpg" alt="Admin dashboard"><br>**Back Office:** one dashboard for all modules |

## Tech stack
- **Backend:** PHP 8.1+ (MVC, PDO), MySQL / MariaDB, Composer
- **Frontend:** HTML5, CSS3, vanilla JavaScript (form validation, AJAX), local fonts, no inline scripts (strict CSP)
- **PDF:** in-house `MiniPDF` library (`agrinova/lib/MiniPDF`) with a shared style (`PdfCharte`)
- **External services:**

| Service | Used by | What for |
|---|---|---|
| Google Gemini | M3, M4, M5, M2 (optional) | leaf diagnosis, equipment recommendation, ticket analysis, translation |
| MyMemory | M2, M5 | free translation, no key needed |
| MapTiler | M7 | satellite and street map of Tunisia |
| Twilio | M2 | SMS notifications (simulation mode without credentials) |
| SMTP | M1 | e-mail verification and password-reset codes |

The M6 assistant calls **no external API**: it runs entirely on the server, from the MySQL data.

## Architecture
```
agrinova/
├── index.php            # single front controller (?action=...), sessions, security headers, role checks
├── config/              # database connection, helpers, *.example.php templates for API keys
├── models/              # entities: private attributes, getters / setters, fromArray()
├── controllers/         # business logic: prepared SQL, validation, AI services, PDF services
├── views/               # display only, every value escaped with e() / htmlspecialchars()
├── lib/MiniPDF/         # PDF generator
├── assets/              # css/, js/ (one file per feature), img/, fonts/
├── database/            # agrinova.sql + one SQL file per module feature
└── docs/                # module documentation, design notes, Git workflow
```
A request goes **front controller → controller → model → view**: `index.php` checks the session and the role,
calls the controller, which runs prepared SQL and fills models, then includes the view.

## Security

| Risk | Protection |
|---|---|
| SQL injection | PDO prepared statements, emulation off, whitelisted sorting |
| XSS | `e()` / `htmlspecialchars()` in every view, Content-Security-Policy without inline scripts |
| CSRF | one token per session in every POST form, checked with `hash_equals()` |
| Passwords | `password_hash()` / `password_verify()`, strong password rules |
| Sessions | `session_regenerate_id()` at login, `HttpOnly` and `SameSite=Lax` cookies, 30-minute timeout |
| Privilege escalation | `requireRole()` on every protected action, role re-read from the database on each request |
| Brute force | 5 failed logins → 5-minute lock |
| Clickjacking | `X-Frame-Options: DENY` |
| API keys | server-side calls only; keys live in `config/*.php` files ignored by Git |

Forms are validated twice: in JavaScript (`data-rules`, error under each field) and again in PHP,
because JavaScript can be turned off.

## Getting started

**Requirements:** XAMPP (Apache + MySQL / MariaDB) with PHP 8.1 or later, Git, Composer.

1. **Clone** the repository into `htdocs`:
   ```bash
   cd C:/xampp/htdocs
   git clone https://github.com/MahdiFakh2006/esprit-pi-2a13-2026-agrinova.git Esprit-PI-2A13-2026-AgriNoVa
   cd Esprit-PI-2A13-2026-AgriNoVa/agrinova
   composer install
   ```
2. **PHP extensions:** in `C:\xampp\php\php.ini`, enable `curl`, `gd`, `fileinfo`, `openssl`, `zip` and `mbstring`;
   set `curl.cainfo` to `C:\xampp\apache\bin\curl-ca-bundle.crt`; then restart Apache.
3. **Database:** start MySQL, open phpMyAdmin, then **Import** `agrinova/database/agrinova.sql`
   (this creates the `agrinova` database).
   Then run the module files from `agrinova/database/` once each, in this order:
   - M1: `migration_verification_email.sql`, `migration_biometrie.sql`
   - M2: `m2_marketplace.sql`, `m2_commande_livraison.sql`, `m2_stock_intelligent.sql`, `m2_promotions.sql`, `m2_avis.sql`, `m2_favoris.sql`, `m2_sms_notifications.sql`, `m2_factures.sql`, `m2_traductions.sql`
   - M3: `m3_diagnostic.sql`, then `m3_demandes_maladie.sql`
   - M4: `m4_location.sql`, then `materiel_photos.sql` (photos for M2 and M4), then `m2_traductions_demo.sql`
   - M5: `m5_donnees_test.sql`, then `m5_avance.sql`
   - M6: `m6_formations.sql`, then `m6_chatbot_calendrier.sql`
   - M7: `m7_oliviers.sql`, then `m7_ia_demo.sql`, then `m7_carte.sql`
4. **Configuration (optional):** copy each `agrinova/config/*.example.php` to the same name without `.example`
   (`ai_config.php`, `ai.php`, `mail.php`, `maps.php`, `sms_config.php`) and fill in your own keys.
   These files are ignored by Git: **never commit them**. Every feature still works without them (see below).
5. **Open** `http://localhost/Esprit-PI-2A13-2026-AgriNoVa/agrinova/`.

## Test accounts
All test accounts use the password **`Agri@2026`**.

| Role | E-mail | Lands on |
|---|---|---|
| Administrator | `admin@agrinova.tn` | Back Office |
| Farmer | `karim@agrinova.tn` | Front Office |
| Seller and trainer | `amel@agrinova.tn` | Front Office |
| Sponsor | `youssef@agrinova.tn` | Front Office |

For online payment tests, use the public test card `4242 4242 4242 4242`, any future date and CVV `123`.
Payment is simulated: only the holder's name and the last four digits are stored.

## Working without the internet
Every AI or online feature has a local fallback, so the platform keeps working during a demo without a network:

| Feature | Without a key or the internet |
|---|---|
| M3 diagnosis | colour analysis of the leaf |
| M4 recommendation | local scoring, shown as "offline mode" |
| M5 ticket analysis | keyword-based local analysis |
| M2 / M5 translation | original text is kept |
| M2 SMS | messages are logged in simulation mode |
| M7 map | list of trees and AI forecast on each tree page |
| M6 assistant | unchanged: it never needs the internet |

## Git workflow
- `main` holds the integrated, working version.
- Each feature or module is developed on its own branch, then merged through a **pull request**.
- Tasks are tracked per member on the GitHub Project board; see [`agrinova/docs/TACHES.md`](agrinova/docs/TACHES.md).
- Secrets (`config/*.php` with keys), `vendor/` and `composer.lock` are never committed.

## Academic context
Integrated project for the **Projet Technologies Web 2A** course at **Esprit School of Engineering**
(academic year 2026-2027), built by six students:
Mohamed Moalla (M1 · M3), Eya Hammami (M2), Mahdi Dhaouadi (M4), Tasnim Trimich (M5),
Mahdi Fakhfakh (M6) and Amine Kochbati (M7).
