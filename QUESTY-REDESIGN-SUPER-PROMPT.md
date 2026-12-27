# Questy — Redesign Super Prompt

> **How to use this document.** This is the executable brief for a complete visual
> and interaction redesign of the Laravel 13 + Vue 3 + Inertia app at
> `D:\laragon\www\qsty-vue`. Read this file first, then
> `D:\laragon\www\qsty\QUESTY-SUPER-PROMPT.md` as the functional reference, then
> inspect the live Vue pages. Execute the redesign end to end. Do not ask for
> clarification on direction, scope, or page list: this document decides those.
>
> **Latest instruction wins.** The 2026-12-24 redesign request replaces the old
> dark-cyan shell (`#121212` / `#00e5ff`) for the product chrome. Functional rules
> in the Questy spec still apply. Visual rules in this file override older
> dark-cyan styling notes.
>
> **Name.** User-facing brand stays **Templanta** until a dedicated rename pass.
> Internal docs may say Questy. Do not ship a mixed brand in the UI.
>
> **This job is design only.** Keep every existing route, prop, action, validation
> rule, autosave, publish snapshot, respondent token, export, webhook, and GDPR
> action working exactly as it does now.

---

## 0. Agent instructions

You are redesigning Templanta, a French questionnaire product used instead of
Google Forms when a publisher needs templates, logic, synthesis, and stats.

Do the work in this order:

1. Follow the standing skills rule in section 1.
2. Inspect the live app and inventory every page in section 6.
3. Install the design system in section 4, including the Heroicons icon system,
   before restyling pages.
4. Restyle every required surface. Do not leave a page on the old dark-cyan look.
5. Verify in the browser on desktop and mobile. Keep functionality intact.
6. Report the design direction used and the pages restyled.

Hard constraints:

- Every user-facing string stays French. Do not rewrite product copy except to
  fix a broken or missing label that already exists in the current UI.
- Do not add features, question types, routes, or backend behaviour.
- Do not rename routes, Inertia page components, or prop keys.
- Do not change PHP controllers, migrations, or JSON schema contracts unless a
  purely presentational asset path requires it.
- Respondents never create an account.
- Preview still writes nothing. Unpublished slugs stay closed.
- No new UI library or CSS framework. Stay on Vue 3, Inertia, Tailwind
  already in the project, and local CSS tokens.
- Use one icon library only: Heroicons via `@heroicons/vue`. Heroicons is
  MIT-licensed, free for personal and commercial use, and has no paid tier.
  Do not mix Lucide, Tabler, Remix Icon, emoji, or a second icon set.
- Prefer system or already-available fonts. If you load a webfont, use one
  family only, self-host or a reliable CDN already acceptable to the project,
  and keep a metric-compatible fallback.
- Runtime: Laragon PHP 8.5
  (`D:\laragon\bin\php\php-8.5.9-Win32-vs17-x64\php.exe`), MySQL 8.4 database
  `templanta`, app URL `http://127.0.0.1:8000/`. Do not use a stray XAMPP `php`
  on PATH.

Out of scope: new product features, Phase J items, AI synthesis, native apps,
OAuth, teams, multi-language, file upload, and a brand rename.

---

## 1. Standing skills rule

Before and during this redesign:

1. Search for skill files: Cursor skills, project `.cursor` / `skills` folders,
   `SKILL.md` files, skills inside `node_modules`, and user-profile skills under
   `C:\Users\lenovo\.cursor` or similar.
2. Read the matching skills before changing code.
3. Require every sub-agent to follow those same skill instructions.
4. If no skills are found, state that explicitly, including where you searched,
   then proceed.

At minimum, read and apply:

- `C:\Users\lenovo\.cursor\skills\instructions\SKILL.md`
- `C:\Users\lenovo\.cursor\skills\ui-design-standards\SKILL.md` and its
  references for typography, colour, layout, components, motion, states,
  accessibility, responsiveness, and verification
- `C:\Users\lenovo\.cursor\skills\unslop-design\SKILL.md` and
  `references/tells.md`
- `C:\Users\lenovo\.cursor\skills\dashboard-design\SKILL.md` for dashboard,
  inbox, and stats
- `C:\Users\lenovo\.cursor\skills\engineering-standards\SKILL.md`
- `C:\Users\lenovo\.cursor\skills\unslop-code\SKILL.md`
- `D:\laragon\www\qsty-vue\node_modules\@inertiajs\vue3\resources\boost\skills\inertia-vue-development\SKILL.blade.php`
- `D:\laragon\www\qsty-vue\.cursor\rules\use-available-skills.mdc`

Project `skills/` does not exist as of 2026-12-24. Re-check before starting.
Netlify, Figma, Firebase, and similar plugin skills are irrelevant unless the
redesign actually touches those platforms.

---

## 2. Functional reference

`D:\laragon\www\qsty\QUESTY-SUPER-PROMPT.md` is the functional source of truth
for what each screen must still do. Use these sections:

| Surface | Spec section | Must still do |
|---|---|---|
| Login, register, reset, verify | 5.1 | Publisher accounts, French errors, session auth |
| Dashboard and model gallery | 5.2, 5.3, 5.14 | Owned list, empty state, duplicate seed, delete |
| Builder | 5.4 | Edit questions, options, logic, settings, autosave, JSON import/export, drag and keyboard reorder |
| Preview, publish, share | 5.5 | Draft vs published snapshot, slug, copy link, closed state |
| Runtime and embed | 5.6, 5.10 | No-login answering, one question, logic, validation, autosave, resume, consent, submit |
| Inbox and synthesis | 5.7 | List, detail, theme scores, verbatim, CSV/JSON, print, delete |
| Stats | 5.8 | Funnel, drop-off, duration, device; no fake metrics |
| Webhooks | 5.9 | Endpoint URL, secret, enable/pause, delivery log |
| Profile, privacy, export, delete | 5.12 | Privacy page, account export, account delete |

If a current page is thinner than the spec, restyle what exists. Do not use the
redesign as a chance to finish missing product features.

Current Laravel routes live in `D:\laragon\www\qsty-vue\routes\web.php`. Current
pages live under `resources/js/Pages`. Current tokens live in
`resources/css/app.css`, `resources/views/app.blade.php`, and hardcoded
`#121212` / `#00e5ff` classes across layouts and components.

---

## 3. What “done” means

The redesign is done only when all of the following are true:

- Every page in section 6 uses the new system. No leftover `#121212` shell,
  neon `#00e5ff` chrome, or Breeze-default dark form styling.
- Navigation, key actions, and empty states use the Heroicons icon system with
  visible French labels.
- Login, register, dashboard, builder, runtime, inbox, stats, webhooks, profile,
  privacy, and share look like one 2026 product.
- All existing actions still work: register, login, logout, duplicate, edit,
  autosave, preview, publish, unpublish, share copy, answer, resume, submit,
  inbox, synthesis, CSV/JSON, stats, webhook save, profile update, account
  export, account delete, privacy page.
- Desktop (~1280) and mobile (~390) layouts remain usable. Essential actions
  are not clipped.
- Keyboard focus is visible. Contrast meets WCAG 2.2 AA.
- `prefers-reduced-motion` disables non-essential motion.
- `npm run build` succeeds. Existing PHP feature tests still pass.
- Browser verification covered the flows in section 8.

---

## 4. Design direction

### 4.1 Product and job

Templanta is a calm publishing tool. Publishers draft, publish, and read
results. Respondents answer one question at a time. The interface should feel
like a current-decade writing and research product: quiet, precise, and easy to
scan. It should not feel like a 2019 admin template, a neon dashboard, or a
generic AI landing page.

### 4.2 Theme decision

Use a **dark dense data-dashboard theme as the default and only theme**.

- Deep charcoal / near-black background, light text, compact tables, tight
  spacing, utilitarian controls, information-forward.
- Do not add a light theme or a theme toggle.
- Do not keep amber, lime, purple, night-studio lime, or the old electric cyan.
- The only product accent is muted rust `#C46A4A`.

A questionnaire’s own `settings.accent` may tint the respondent progress bar or
primary answer action. Product chrome — nav, publisher pages, auth — uses the
system accent below.

### 4.3 Colour tokens

Define semantic CSS variables. Name tokens by role. The dense dashboard scopes
these on `.q-dense-dark`.

| Token | Value | Role |
|---|---|---|
| `--canvas` | `#121417` | Page background |
| `--surface` | `#1A1D21` | Tables and panels |
| `--surface-2` | `#23272C` | Table headers and wells |
| `--ink` | `#F2F0EB` | Primary text |
| `--muted` | `#A39E96` | Secondary text |
| `--line` | `#32373E` | Borders |
| `--accent` | `#C46A4A` | Primary actions and focus |
| `--accent-ink` | `#1A100C` | Text on accent |
| `--danger` | `#E08A7A` | Destructive |
| `--ok` | `#8FCB9B` | Success |
| `--focus` | `#C46A4A` | Focus ring |

Rules:

- One accent. No second brand colour on feature cards.
- Status always has a text label, not colour alone.
- Check contrast for text, borders, placeholders, disabled, and focus.
- Compact tables, tight spacing, utilitarian controls.
- No purple, indigo-violet gradients, glow shadows, glassmorphism, or aurora
  backgrounds.
- No amber, lime, or light editorial palette.

### 4.4 Typography

- One family: `"Sora", "Segoe UI", sans-serif`.
- Do not use Syne, Inter, or Manrope as the brand face.
- Roles:
  - Page title: 28/34, weight 600
  - Section title: 18/24, weight 600
  - Body: 16/24, weight 400
  - Secondary: 14/20
  - Label: 13/18, weight 600, sentence case
  - Numeric KPI: 28/32, tabular lining figures
- Body measure under ~72 characters on reading pages such as privacy and
  synthesis.
- No all-caps eyebrows above every heading. No decorative italic word in titles.

### 4.5 Space, radius, elevation

- Spacing scale: 4, 8, 12, 16, 24, 32, 48, 64.
- Page gutter: 16 mobile, 24 tablet, 32 desktop.
- Content width: 1120 for publisher workspaces, 640 for auth and respondent
  runtime, 720 for privacy and synthesis reading.
- Radius: 10 for controls, 16 for cards, 999 for pills/status only.
- Elevation: one soft shadow for overlays and the sticky builder bar. Cards
  use border + surface, not stacked drop shadows.
- Related items sit closer than unrelated groups.

### 4.6 Motion

- 140–180 ms ease for hover, focus, and panel changes.
- Question change in the runtime may fade/slide 8 px. Nothing else should
  choreograph on every section.
- Honour `prefers-reduced-motion: reduce`: instant state changes, no slide.
- Motion never replaces a text status such as « Enregistré ».

### 4.7 Layout language

- Card-based, but not a card inside a card inside a card.
- Publisher shell: slim top bar, page title, then the working surface.
- Dashboard: owned questionnaires as a scannable list or two-column cards;
  models as a quieter gallery underneath. Empty state is one sentence and the
  gallery, not an illustration essay.
- Builder: three zones on desktop — question list, editor, settings. On mobile,
  stacked list then editor then settings. Keep Monter / Descendre.
- Runtime: one question, generous whitespace, large answer targets, visible
  progress « Question X / Y ».
- Stats: answer the publisher’s questions first — funnel, drop-off table,
  duration, device. Do not start from four identical KPI tiles as decoration.
  Real numbers from the backend only.
- Inbox: dense enough to scan, synthesis first on the detail page.
- Auth: centred form, no marketing hero, no fake social proof.

### 4.8 Controls

Restyle the shared Breeze components so every page inherits the system:

- `PrimaryButton`, `SecondaryButton`, `DangerButton`
- `TextInput`, `InputLabel`, `InputError`, `Checkbox`
- `NavLink`, `ResponsiveNavLink`, `Dropdown`, `Modal`
- `GuestLayout`, `AuthenticatedLayout`, `ApplicationLogo`

Control rules:

- Visible labels. Placeholders are never the only label.
- Inputs: 44 px min height, 10 px radius, surface fill, line border, accent
  focus ring.
- Primary button: accent fill, accent-ink text, no glow.
- Secondary: surface fill, line border.
- Danger: text or outline in `--danger`, never a giant red slab unless the
  action is the page’s only destructive confirm.
- Checkboxes and radios: label after the control.
- Buttons hug their label. Do not stretch a short action across the row.
- Disabled and loading states stay readable.

### 4.8b Icon system

The product uses a coherent Heroicons icon system. Icons support the label;
they do not replace it.

- Library: Heroicons, imported from `@heroicons/vue/24/outline`. One style
  only. Default size `18` in nav and buttons, `20` in empty states.
- License: MIT. Free, open source, no paid tier.
- Use icons in navigation, primary and secondary actions, empty states, and
  key questionnaire actions: Modifier, Aperçu, Partager, Réponses, Stats,
  Dupliquer, Supprimer, Enregistrer, Publier, Copier.
- Pair every icon with a visible French text label, except the mobile menu
  button, which keeps `aria-label="Menu"`.
- Colour: default icons use `--muted` or `--ink`. A restrained accent
  treatment is allowed for the current nav item, the primary action, and
  empty-state marks. Do not paint every icon in the accent colour.
- Empty states may show one quiet Heroicons mark above the sentence. Do not
  build three identical icon cards as a fake feature section.
- Do not use emoji as interface icons.
- Decorative icon squares, glowing icon badges, and mixed icon families
  are out.

### 4.9 Forbidden looks

Do not ship:

- The current `#121212` / `#00e5ff` template
- Purple SaaS gradients and glass cards
- Emoji used as interface icons
- Three identical icon cards as a fake feature section
- Mixed icon libraries or unlabelled icon-only actions
- Fabricated metrics, testimonials, or logos
- Placeholder copy
- A second visual language on auth vs publisher vs respondent pages

Respondent pages may be calmer and narrower than the publisher shell. They must
still use the same type, radius, and tokens.

---

## 5. Implementation rules

1. Create the token layer first in `resources/css/app.css` and
   `resources/views/app.blade.php`. Remove the inline dark body styles.
2. Update `tailwind.config.js` so utilities can use the new tokens. Keep
   Tailwind 3 already in the project.
3. Restyle shared components and both layouts.
4. Restyle pages. Replace hardcoded hex classes with tokens or semantic
   utilities.
5. Keep Inertia patterns: `Head`, `Link`, `useForm`, `router`, Ziggy
   `route()`.
6. Keep French labels and existing `route()` names.
7. Do not add Pinia or a component library. Add `@heroicons/vue` once and
   wrap it in a shared `AppIcon` component. Use that component everywhere
   an icon appears. Keep a visible text label beside the icon.
8. Print CSS on the synthesis page must stay readable on white paper.
9. Embed runtime (`/e/{slug}`) uses the respondent layout with no publisher
   chrome.
10. After edits, re-read changed files. Run `npm run build`. Run the existing
    questionnaire feature tests with Laragon PHP.

If a sub-agent is used, give it this file, the skills rule, and a page subset.
One agent owns tokens and shared components before page agents start.

---

## 6. Pages and surfaces to restyle

Restyle every item. Related auth and system pages are included so the product
does not keep a dated leftover screen.

### 6.1 Required by the redesign request

| Page | File | Design job |
|---|---|---|
| Login | `resources/js/Pages/Auth/Login.vue` | Quiet auth card, clear errors, remember, reset, register link |
| Register | `resources/js/Pages/Auth/Register.vue` | Same auth system, four fields, French validation |
| Dashboard | `resources/js/Pages/Dashboard.vue` | Owned questionnaires, empty state with one Heroicons mark, model gallery, labelled icon actions |
| Builder | `resources/js/Pages/Builder/Edit.vue` | List, editor, settings, save state, publish actions |
| Runtime | `resources/js/Pages/Runtime/Show.vue` | Welcome, one question, consent, closing, preview banner |
| Inbox list | `resources/js/Pages/Inbox/Index.vue` | Filters, in-progress count, exports, open row |
| Inbox detail | `resources/js/Pages/Inbox/Show.vue` | Synthesis first, verbatim, print, delete |
| Stats | `resources/js/Pages/Stats/Show.vue` | Funnel, drop-off, duration, device, country |
| Webhooks | `resources/js/Pages/Webhooks/Edit.vue` | URL, enabled, secret, delivery log |
| Profile | `resources/js/Pages/Profile/Edit.vue` and partials | Identity, password, export, delete |
| Privacy | `resources/js/Pages/Privacy.vue` | Readable French privacy page |
| Share | `resources/js/Pages/Templates/Share.vue` | Public URL, copy, embed snippet, unpublished state |

### 6.2 Required for a complete product pass

| Page | File | Design job |
|---|---|---|
| Welcome | `resources/js/Pages/Welcome.vue` | Public entry, login/register, no Laravel version brag as the hero |
| Forgot password | `resources/js/Pages/Auth/ForgotPassword.vue` | Same auth system |
| Reset password | `resources/js/Pages/Auth/ResetPassword.vue` | Same auth system |
| Confirm password | `resources/js/Pages/Auth/ConfirmPassword.vue` | Same auth system |
| Verify email | `resources/js/Pages/Auth/VerifyEmail.vue` | Same auth system |
| Closed runtime | `resources/js/Pages/Runtime/Closed.vue` | Calm closed message |
| Guest layout | `resources/js/Layouts/GuestLayout.vue` | New auth frame |
| App layout | `resources/js/Layouts/AuthenticatedLayout.vue` | New publisher chrome |
| Shared components | `resources/js/Components/*.vue` | Tokens, focus, states, Heroicons `AppIcon` |
| Document shell | `resources/views/app.blade.php`, `resources/css/app.css` | Theme, type, canvas |

Welcome is not in the short page list, but leaving it on the old dark-cyan
template would make the redesign incomplete.

---

## 7. Page-level interaction notes

These are visual and interaction refinements only. Do not change what the
server accepts.

**Auth.** Autofocus the first field. Errors sit under the field. Primary action
is obvious. Links to the other auth screens remain.

**Dashboard.** Status « Publié » / « Brouillon » is a text pill. Primary action
on an owned card is Modifier. Destructive Supprimer stays secondary and still
asks for confirmation. Empty state points to the models below.

**Builder.** Selected question is obvious without relying on colour alone.
Save state « Enregistré » / « Échec de l’enregistrement » stays visible.
Drag handles remain. Keyboard reorder remains. JSON import/export remain.
Publish errors remain visible in French.

**Runtime.** Large tap targets. Required errors appear next to the question.
Progress counts visible questions only. Preview banner stays. Consent checkbox
stays required. Resume after reload must still work.

**Inbox.** Filters look like filters, not primary navigation. Incomplete CSV
stays labelled as incomplete. Synthesis order stays: summary, theme scores,
key answers, verbatim.

**Stats.** Show the real empty state when there are no visits. Do not invent
charts if the current page has tables. If you add a simple bar for the funnel,
it must encode the real numbers already returned by the backend.

**Webhooks.** Secret is readable and copyable as text. Failed deliveries show
the stored error text.

**Share.** Copy buttons keep working. Unpublished questionnaires still explain
that a public link appears after publish.

**Profile.** Export remains a real download link. Delete still requires the
password confirmation already in the form.

**Privacy.** Long French paragraphs, comfortable measure, link back home.

---

## 8. Verification

Use the browser. A screenshot of one page is not verification.

Publisher account for local checks, if it still exists:
`questy.phases@example.com` / `password`. If it does not, register a new
French publisher account.

Walk this path after the restyle:

1. Welcome → login → dashboard.
2. Duplicate « Sondage de satisfaction ». Confirm the draft opens in the
   builder.
3. Edit a follow-up help text. Confirm autosave or Enregistrer.
4. Preview. Confirm the banner and that preview writes no response.
5. Publish. Open Share. Copy is optional; the public URL must be visible.
6. Open the public slug. Answer with « Non » so the follow-up appears. Reload
   and confirm resume. Submit with consent.
7. Open inbox, synthesis, CSV.
8. Open stats and webhooks.
9. Open profile, export link, privacy.
10. Repeat login, dashboard, builder, and runtime at ~390 px width.
11. Tab through login and the runtime. Focus must be visible.
12. Confirm unpublished or closed slug still shows the closed page.

Also run:

```text
D:\laragon\bin\php\php-8.5.9-Win32-vs17-x64\php.exe artisan test --filter=QuestionnaireFlowTest
npm run build
```

If SQLite is required for PHPUnit, load Laragon’s sqlite extensions. Do not
claim tests passed if they were not run.

---

## 9. Report format

When finished, report:

1. Design direction in one short paragraph: theme, type, accent, layout.
2. Pages and shared surfaces restyled, using the names in section 6.
3. Functional checks that passed in the browser.
4. Commands run and their results.
5. Anything not verified.

Do not start unrelated feature work after the report.

---

## 10. Current visual debt to remove

As of 2026-12-24 the app still uses:

- Body `#121212` / `#f5f5f5` in `app.blade.php`
- Tokens `--shell`, `--cyan`, `--surface`, `--border` in `app.css`
- Hardcoded `bg-[#121212]`, `bg-[#1a1a1a]`, `border-[#2e2e2e]`,
  `text-[#00e5ff]`, `bg-[#00e5ff]` across layouts, auth, dashboard, builder,
  runtime, inbox, stats, webhooks, share, privacy, and profile
- Breeze inputs and buttons recoloured for the old dark shell

Replace that system completely. A page that still looks like the old template
means the redesign is not done.
