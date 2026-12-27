# Prompt détaillé — Évolutions Templanta (répondants, listes en tiroirs, 7 thèmes, webhooks TLS)

> À utiliser tel quel comme cahier des charges (ou comme prompt pour un agent de développement).
> Contexte : application Laravel + Inertia + Vue 3 + Tailwind 3.2.1 nommée **Templanta**, interface en français,
> sans nouvelle bibliothèque ni gestionnaire d’état externe. Les jetons de design existants (variables CSS
> `--canvas`, `--surface`, `--surface-2`, `--ink`, `--muted`, `--line`, `--line-strong`, `--accent`,
> `--accent-text`, `--accent-hover`, `--accent-active`, `--accent-ink`, `--danger`, `--ok`, `--focus`, `--shadow`),
> les classes `.q-*` et les composants existants doivent être réutilisés et étendus, pas remplacés.

## 1. Répondre en mode « page » ou « une question à la fois »

**Objectif** : le créateur d’un questionnaire choisit la présentation des questions pour les répondants.

- Nouveau réglage de schéma `schema.settings.displayMode` : `"single"` (valeur par défaut si absent) ou `"page"`.
- Builder, panneau « Paramètres du questionnaire » : section « Déroulé » avec un contrôle segmenté accessible
  (`.q-seg`, `aria-pressed`) : « Une question à la fois » (avec description : progression question par question,
  idéal pour les formulaires longs) et « Toutes les questions sur une page » (avec description : le répondant voit
  tout le formulaire, les questions conditionnelles apparaissent et disparaissent en direct).
- Runtime public (`/q/{slug}`), aperçu (`preview`) et iframe (`/e/{slug}`) :
  - **Mode une question** : comportement actuel conservé (accueil → une question → consentement → fin), mais
    extrait dans un composant de champ réutilisable.
  - **Mode page** : accueil → page unique listant toutes les questions visibles, avec numérotation, astérisque
    obligatoire, aide, champs accessibles (`label` lié, `aria-invalid`, `aria-describedby` pour les messages
    d’erreur par question), consentement en bas de page (texte + case à cocher), barre de progression « X / N
    répondues » et bouton « Envoyer » (ou « Envoyer » désactivé tant que le consentement n’est pas coché).
  - Logique conditionnelle : en mode page, les questions dont la condition n’est pas remplie sont masquées et
    mises à jour immédiatement à chaque réponse ; les réponses aux questions masquées ne sont ni validées ni
    envoyées comme obligatoires (le serveur utilise déjà `Logic::visibleQuestions`).
  - Sauvegarde : en mode page, l’enregistrement automatique (endpoint `save`) est déclenché avec un léger
    debounce ; en cas de reprise d’un brouillon, les réponses sont pré-remplies.
  - Validation client : champs obligatoires, e-mail, nombre ; en cas d’erreur, messages en français sous chaque
    question, focus et défilement vers la première question en erreur, résumé d’erreurs en tête de formulaire.
  - Consentement : si le texte `consentText` est vide, utiliser un texte par défaut clair et traduit.
  - Le rendu doit rester lisible sur mobile 390 px (une colonne, cibles tactiles ≥ 44 px) et respecter
    `prefers-reduced-motion`.

## 2. Comptes répondants et section « Mes réponses »

**Objectif** : un répondant connecté (ou qui crée un compte) retrouve ses réponses ; il peut aussi choisir de
répondre sans compte.

### Base de données
- `responses.user_id` (entier non signé, nullable, indexé avec `template_id`) pour rattacher une réponse à un compte.
- `users.theme` (chaîne 32, nullable) pour mémoriser le thème choisi (voir section 4).
- Modèles : `Response::user()` et `User::responses()`, champs `fillable` mis à jour.

### Parcours répondant sur `/q/{slug}`
- Si l’utilisateur est connecté (`auth()->user()`), sa réponse est automatiquement liée à son compte.
- Écran d’accueil : encart « Compte » discret :
  - **Anonyme** : question « Vous avez un compte ? » avec bouton « Se connecter ou créer un compte » ouvrant une
    **modale** (onglets Connexion / Créer un compte via `.q-seg`), et mention « Vous pouvez aussi répondre sans
    compte ». Champs : e-mail + mot de passe + « Se souvenir de moi » ; ou nom, e-mail, mot de passe, confirmation
    (règles existantes : mot de passe de 10 caractères minimum, messages de validation en français).
  - **Connecté** : pastille avec le nom du compte et lien « Mes réponses » (plus « Se déconnecter »).
- Les endpoints de compte dédiés au formulaire sont des JSON same-origin (CSRF XSRF), sans quitter la page :
  - `POST /q/{slug}/account/login` : authentifie, lie le brouillon courant (cookie ou `token` fourni) au compte,
    renvoie `{ user: { name, email } }`. En cas d’échec : 422 avec message français.
  - `POST /q/{slug}/account/register` : crée le compte (nom, e-mail, mot de passe confirmé), connecte
    (`Auth::login`), lie le brouillon courant, renvoie `{ user }`.
  - `POST /q/{slug}/account/logout` : déconnecte et renvoie `{ ok: true }`.
  - Session expirée/CSRF : message d’erreur clair, formulaire réutilisable.
- Liaison : si un brouillon anonyme existe (cookie `templanta_{templateId}` ou `token`) et que le répondant se
  connecte/crée un compte, ce brouillon est rattaché au compte. Si la réponse est déjà soumise (écran de fin),
  proposer « Créer un compte pour conserver cette réponse » : le compte est créé/connecté et la réponse liée
  (preuve = jeton de réponse secret).
- Reprise : un utilisateur connecté qui rouvre `/q/{slug}` sans cookie reprend automatiquement son brouillon
  (`status = brouillon`) lié à son compte. Une réponse déjà soumise n’est pas écrasée.
- À l’envoi : `user_id` est renseigné si l’utilisateur est authentifié ; webhooks, synthèse et statistiques
  inchangés.

### Page « Mes réponses » (`/mes-reponses`, middleware `auth`)
- Accessible à tout compte connecté (sans exiger l’e-mail vérifié), entrée « Mes réponses » dans la barre de
  navigation desktop et mobile à côté de « Tableau de bord » et « Profil ».
- Liste les réponses de l’utilisateur (soumises et brouillons), les plus récentes d’abord : titre du
  questionnaire, statut (pastille Soumise / Brouillon), date de soumission ou de démarrage, nombre de réponses
  renseignées / total.
- Filtre segmenté (Toutes / Soumises / Brouillons) avec compteurs, recherche insensible aux accents sur le titre.
- **Modale de détail** : cliquer une réponse (ou « Voir le détail ») ouvre une modale native (`<dialog>`,
  `.q-dialog`, titre `aria-labelledby`, fermeture Échap / clic extérieur / bouton) listant chaque question et la
  réponse lisible (libellés d’options, Oui/Non, listes, « — » si vide). Pied de modale : « Reprendre » pour un
  brouillon (lien `/q/{slug}?token=…`), « Ouvrir le questionnaire » pour un questionnaire publié, « Supprimer »
  pour ses propres réponses avec confirmation dans une modale dédiée (`DELETE /mes-reponses/{response}`).
- État vide illustré avec lien vers l’accueil/tableau de bord.
- Le titre de page et les libellés sont en français ; aucune fuite de réponses d’autres utilisateurs
  (contrôle de propriété `user_id` stricte, 404 sinon).

## 3. Listes en modales et tiroirs latéraux

**Objectif** : désencombrer les pages et rendre les listes longues consultables sans quitter le contexte.

- Composant générique **tiroir latéral** `AppDrawer` (Vue) basé sur `<dialog>` natif :
  - Desktop : panneau latéral droit pleine hauteur (largeur ~420 px), animation d’entrée douce ;
  - Mobile (< 640 px) : feuille basse (bottom sheet) pleine largeur, hauteur max ~88dvh, coins supérieurs arrondis ;
  - Accessibilité : `aria-labelledby`, titre visible, bouton fermer 44 px avec `aria-label`, fermeture Échap,
    clic sur le fond, focus initial sur le premier contrôle, défilement interne `overflow-y: auto`, pas de
    défilement du corps en arrière-plan.
  - Slot `header`/titre + slot par défaut + slot `footer` optionnel.
- Applications :
  1. **Tableau de bord — Activité récente** : la carte conserve les 5 dernières entrées et affiche un bouton
     « Tout voir » qui ouvre un tiroir listant toute l’activité (réponses + webhooks, jusqu’à 60 entrées) avec
     filtre segmenté Tout / Réponses / Webhooks et compteur de résultats. Les données sont fournies par
     `DashboardController` (liste complète, le composant en affiche 5 en ligne).
  2. **Builder — Liste des questions** : nouveau bouton « Questions » dans la barre d’outils (icône liste)
     ouvrant un tiroir listant toutes les questions avec numéro, libellé, type, badges Obligatoire / Condition,
     champ de recherche, clic = sélection + défilement vers la question, bouton « Ajouter une question ».
     Le tiroir se ferme après sélection sur mobile.
  3. **Mes réponses** : détail d’une réponse en modale (voir section 2) + confirmation de suppression en modale.
  4. **Thème** : le sélecteur de thème s’ouvre dans un tiroir « Apparence » (voir section 4).
- Côté serveur, les entrées d’activité sont limitées et échappées comme aujourd’hui (aucun secret exposé).

## 4. Six nouveaux thèmes complets (7 avec le thème par défaut)

**Objectif** : six designs complets de toute l’application, nommés simplement, avec personnalité, animations
variées et excellente lisibilité. Le thème par défaut actuel (sombre, accent terre cuite) est conservé sous le
nom **Ardoise**.

| id | Nom | Direction | Mode | Police | Animations |
|----|-----|-----------|------|--------|------------|
| `ardoise` | **Ardoise** | Thème actuel (défaut) | sombre | Sora | sobres (150 ms) |
| `cassette` | **Cassette** | Rétro analogique 70/80 : brun chaud, crème, orange ambré, titres serif, bordures épaisses, ombres dures décalées, libellés en capitales espacées | sombre | Fraunces (titres) + Sora | moyennes : boutons qui s’enfoncent, cartes qui se soulèvent, légère trame |
| `cocon` | **Cocon** | Super doux et enveloppant : crème chaud, terracotta, très grands rayons, ombres diffuses, formes douces, typographie arrondie | clair | Nunito | lentes et organiques : halos flottants en arrière-plan, respiration douce au survol |
| `mirage` | **Mirage** | UI années 2000 glossy / « Web 2.0 » : bleu argenté, dégradés vitrés, reflets, boutons brillants, barre d’en-tête bleutée | clair | Tahoma / Verdana (système) | reflets qui glissent au survol, transitions vives |
| `brume` | **Brume** | Calme brumeux : gris-bleu très clair, blanc, bleu ardoise, lignes fines, beaucoup d’air | clair | Sora | minimales : apparition en fondu légèrement floutée, 200 ms |
| `aurore` | **Aurore** | Nuit polaire et aurores boréales : bleu nuit profond, verre dépoli, accent ambré, halos animés | sombre | Space Grotesk | marquées : fond auroral en mouvement lent, entrées en cascade, lueur pulsée, dégradé animé sur les boutons |
| `papier` | **Papier** | Éditorial minimal : papier ivoire, encre, brique, filets fins, titres serif, quasi pas de rayons | clair | Fraunces (titres) + Sora | quasi nulles : soulignés nets, transitions instantanées |

**Exigences transverses**
- Toutes les couleurs passent par des variables CSS sur `html[data-theme="…"]` ; les classes `.q-*` existantes
  (cartes, boutons, champs, pastilles, alertes, dialogues, segments, cases, switches) et les classes Tailwind
  utilisant `var(--…)` s’adaptent automatiquement. Remplacer les couleurs codées en dur dans `app.css`
  (`#2a2f35`, `#1c0f0b`, `rgba(...)`) par des variables thémées.
- Nouvelles variables : `--font-sans`, `--font-display`, `--radius-card`, `--radius-control`, `--radius-field`,
  `--surface-hover`, `--row-hover`, `--accent-rgb`, `--ok-rgb`, `--danger-rgb`, `--accent-border`, `--ok-border`,
  `--danger-border`, `--danger-ink`, `--danger-solid-hover`, `--focus-ring`, `--backdrop`, `--selection-ink`.
- Textes : chaque thème doit conserver un contraste AA (texte principal ≥ 4,5:1, texte secondaire ≥ 4,5:1 sur
  sa surface, boutons accent lisibles). Les champs, focus visibles et états désactivés restent clairs.
- `color-scheme` adapté (dark pour Ardoise/Cassette/Aurore, light pour les autres).
- `prefers-reduced-motion: reduce` neutralise toutes les animations/transitions, y compris les fonds animés.
- Polices chargées via `fonts.bunny.net` uniquement pour les thèmes qui en ont besoin (Fraunces, Nunito,
  Space Grotesk + Sora existant) ; pas de dépendance npm supplémentaire.
- **Application immédiate** : script inline dans `<head>` (avant le rendu) qui lit `localStorage.templanta_theme`
  puis le cookie `templanta_theme` puis le thème du compte (`users.theme`) et pose `data-theme` sur `<html>`
  (anti-flash). Le cookie est mis à jour à chaque changement pour que le serveur puisse aussi poser l’attribut
  au rendu initial.
- **Sélecteur de thème** : tiroir « Apparence » accessible depuis la barre d’en-tête de l’application (bouton
  icône palette avec `aria-label`) et depuis une section « Apparence » du Profil. Chaque thème est présenté sous
  forme de carte cliquable avec aperçu en direct (mini palette de couleurs + type), nom, description courte,
  badge « Actuel » et `aria-pressed`. Le changement s’applique instantanément ; pour un utilisateur connecté, il
  est enregistré (`PATCH /apparence`, validé contre la liste blanche) et réappliqué à la reconnexion.
- Mise à jour (design par questionnaire) : le runtime public et l’aperçu appliquent désormais le design
  propre au questionnaire (`schema.settings.theme` + `schema.settings.design`), et non plus le thème de
  l’appareil. Le thème de l’espace reste utilisé pour le tableau de bord, l’éditeur et le profil, et il est
  restauré à la sortie du runtime. Voir `App\Support\QuestionnaireDesign`, `resources/js/design.js` et
  `Builder/parts/DesignPanel.vue`.
- Les métadonnées `theme-color` sont mises à jour par thème.

## 5. Correctif webhooks — certificat SSL (`cURL error 60`)

**Problème** : `cURL error 60: SSL certificate problem: unable to get local issuer certificate (20)` lors de la
livraison d’un webhook HTTPS (Discord), car PHP n’a pas de `curl.cainfo` / `openssl.cafile` configuré.

**Solution attendue** (sans jamais désactiver la vérification TLS) :
- Embarquer un bundle CA Mozilla à jour dans `storage/certs/cacert.pem` (source officielle `curl.se/ca/cacert.pem`).
- `Webhooks::caBundle()` : utilise `config('services.webhooks.ca_bundle')` (env `WEBHOOK_CA_BUNDLE`) si un
  fichier valide est fourni, sinon le bundle embarqué, sinon `null`.
- Dans `Webhooks::deliver()`, appliquer `->withOptions(['verify' => $bundle])` quand un bundle est disponible,
  en conservant signature HMAC, en-têtes, statuts, erreurs et politique de nouvelle tentative.
- Documenter la variable optionnelle dans `.env.example`.
- Test automatisé : livraison webhook (Http::fake) toujours marquée livrée, et présence du bundle embarqué.
- Vérification manuelle : une requête HTTPS réelle vers l’API Discord (sans envoyer de message) doit renvoyer
  200 avec le bundle ; l’événement en échec peut ensuite être retenté et livré.

## 6. Contraintes et critères d’acceptation

- Aucune nouvelle bibliothèque JS/PHP, pas de Pinia ; respect de Tailwind 3.2.1 (pas de `line-clamp` natif ni de
  classes logiques `ms-*`/`text-start`).
- Toute l’interface reste en français ; messages de validation français ; dates et libellés cohérents.
- Accessibilité : navigation clavier des tiroirs/modales (focus contenu, Échap, retour du focus), `aria-*`
  corrects, cibles ≥ 44 px, focus visibles, contrastes AA sur les 7 thèmes.
- Mobile 390 px sans débordement horizontal sur Dashboard, Profil, Mes réponses, Runtime (modes simple et page),
  Builder et tiroirs.
- Tests PHPUnit : parcours répondant en mode page (validation serveur + soumission), création de compte et
  rattachement de la réponse, reprise du brouillon par compte connecté, « Mes réponses » (liste, détail,
  suppression, isolation entre utilisateurs), préférence de thème (validation + enregistrement), webhooks.
- Build Vite sans erreur, aucune erreur console ni réponse réseau en échec lors des vérifications navigateur.
