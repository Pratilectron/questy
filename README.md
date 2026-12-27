# Questy

**Craft beautiful questionnaires, publish them at a clean URL, and collect answers one by one, on a page, or in a grid.**

[![GitHub stars](https://img.shields.io/github/stars/Pratilectron/questy?style=flat-square)](https://github.com/Pratilectron/questy/stargazers)
[![GitHub forks](https://img.shields.io/github/forks/Pratilectron/questy?style=flat-square)](https://github.com/Pratilectron/questy/network/members)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=flat-square)](LICENSE)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-4FC08D?style=flat-square&logo=vuedotjs&logoColor=white)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?style=flat-square&logo=php&logoColor=white)

Questy is a questionnaire builder (interface in French) built with Laravel, Inertia and Vue. Design a questionnaire in a drag-and-drop-style builder, publish it to a short readable URL (`/q/your-questionnaire`), and read the answers in a synthesis, a statistics page, or a CSV export. Respondents can answer with or without an account; drafts autosave and can be resumed later.

<table>
  <tr>
    <td width="50%"><img src="artifacts/04-builder-desktop.png" alt="Questy builder"></td>
    <td width="50%"><img src="artifacts/09-runtime-question.png" alt="Respondent answering a Questy questionnaire"></td>
  </tr>
  <tr>
    <td align="center"><b>Builder</b> — questions, logic, design</td>
    <td align="center"><b>Respondent view</b> — one question at a time</td>
  </tr>
</table>

## ✨ Features

### Builder
- **9 question types** — short/long text, email, number, date, single/multiple choice, yes-no, rating scale
- **Conditional logic** — show/hide questions based on previous answers
- **Pre-publish checklist** — catches missing labels, empty options and broken logic before you go live
- **Per-questionnaire design** — theme, accent color, fonts, corner radius and width, saved with the questionnaire
- **Import / export as JSON**, duplicate questions and whole questionnaires

### Respondent experience
- **Three display modes**, chosen per questionnaire by its creator:
  - *One by one* — focused, step-by-step progression
  - *Single page* — the whole form on one page, conditional questions appear live
  - *Grid* — questions laid out side by side in columns on one page
- **Embeddable** version (`/e/{slug}`) for iframes
- **Autosaved drafts** with resume, respondent accounts to keep every answer in one place
- Consent screen and per-questionnaire closing text

### Responses
- Inbox with **synthesis** (verbatim comments, theme scores), **statistics** and **CSV export**
- **Webhooks** on new responses, with delivery log and manual retry
- Clean, unique, length-bounded public slugs that never change once published — built to scale to unlimited questionnaires

## 🚀 Quick start

Requirements: PHP 8.4+, Composer, Node.js 20+, and a MySQL (or MariaDB) database.

```bash
git clone https://github.com/Pratilectron/questy.git
cd questy

composer install
cp .env.example .env          # then set DB_* to your database
php artisan key:generate
php artisan migrate

npm install
php artisan dev               # Laravel + Vite (hot reload) in one command
```

Then open **http://127.0.0.1:8000**, create an account, build your first questionnaire and publish it — the public link looks like `/q/my-questionnaire`.

For a production build of the frontend only: `npm run build`.

## 🧪 Testing

```bash
php artisan test
```

The suite covers authentication, the questionnaire flow (publish → answer → inbox/CSV), display modes, respondent accounts, themes/design, and webhooks.

## 🛠 Tech stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.5, Sanctum |
| Frontend | Vue 3, Inertia.js v2, Vite, Tailwind CSS |
| Database | MySQL / MariaDB (SQLite supported) |
| Routing helpers | Tightenco Ziggy (named routes in Vue) |

## 🔗 Main URLs

| Route | Purpose |
|---|---|
| `/q/{slug}` | Public questionnaire |
| `/e/{slug}` | Embeddable questionnaire |
| `/dashboard` | Your questionnaires and their answers |
| `/mes-reponses` | A respondent's own submitted answers |

## 📄 License

Released under the [MIT License](LICENSE).
