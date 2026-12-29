# SoloInvoice — Spécification fonctionnelle

> Document de référence du projet : **qui** utilise SoloInvoice, **ce qu'il peut faire**, **comment** ça se passe étape par étape, et **quels fichiers** il faudra créer.
> **Langue** : les documents du projet sont en français ; le site, le code, ses commentaires et les tests sont en anglais.
> Les diagrammes sont écrits en [Mermaid](https://mermaid.js.org/) : GitHub les dessine tout seul ; dans VS Code, installer l'extension « Markdown Preview Mermaid Support » puis ouvrir l'aperçu (`Ctrl+Shift+V`).

---

## 1. En une phrase

SoloInvoice est une **plateforme de facturation pour travailleurs autonomes** : chaque freelance y gère ses clients, ses projets et son temps, génère des factures PDF qu'il envoie par courriel, ses clients les paient en ligne par carte, et les factures en retard sont relancées automatiquement.

---

## 2. Les personnages (acteurs)

| Acteur | Qui c'est | A un compte ? |
|---|---|---|
| **Visiteur** | Quelqu'un qui découvre le site | Non |
| **Freelance** | Le travailleur autonome qui facture. C'est **l'utilisateur principal**. | Oui (inscription) |
| **Client du freelance** | La personne ou l'entreprise qui reçoit la facture et la paie | **Non** : il accède à sa facture par un lien secret reçu par courriel |
| **Administrateur** | Toi, le propriétaire de la plateforme | Oui (un freelance avec le rôle admin) |
| **Système** (planificateur + file d'attente) | Laravel qui travaille tout seul : envoie les courriels, fait les relances chaque jour | — |
| **Stripe** (service externe) | Encaisse les paiements par carte et prévient SoloInvoice | — |

### Qui peut faire quoi (cas d'utilisation)

```mermaid
flowchart LR
    V([Visiteur])
    F([Freelance])
    C([Client du freelance])
    A([Administrateur])
    S([Système])
    ST([Stripe])

    subgraph Public
        UC1[Voir la page d'accueil]
        UC2[S'inscrire]
        UC3[Se connecter / se déconnecter]
        UC4[Réinitialiser son mot de passe - plus tard]
    end

    subgraph Espace freelance
        UC0[Modifier son profil<br/>nom, courriel, mot de passe]
        UC5[Gérer son profil d'entreprise<br/>nom, adresse, taxes, taux horaire]
        UC6[Relier son compte Stripe]
        UC7[Gérer ses clients]
        UC8[Gérer ses projets]
        UC9[Noter son temps]
        UC10[Créer une facture<br/>à partir du temps + lignes libres]
        UC11[Voir / télécharger le PDF]
        UC12[Envoyer la facture par courriel]
        UC13[Marquer payée à la main<br/>virement, chèque]
        UC14[Annuler une facture]
        UC15[Voir son tableau de bord]
    end

    subgraph Côté client du freelance
        UC16[Ouvrir sa facture par le lien du courriel]
        UC17[Payer par carte]
    end

    subgraph Administration
        UC18[Voir les freelances inscrits et les statistiques]
    end

    subgraph Automatique
        UC19[Envoyer les courriels en arrière-plan]
        UC20[Relancer les factures en retard]
        UC21[Confirmer un paiement - webhook]
    end

    V --> UC1 & UC2 & UC3
    F --> UC0 & UC3 & UC4 & UC5 & UC6 & UC7 & UC8 & UC9 & UC10 & UC11 & UC12 & UC13 & UC14 & UC15
    C --> UC16 & UC17
    A --> UC18
    S --> UC19 & UC20
    ST --> UC21
```

**Règle d'or de sécurité** : un freelance ne voit et ne modifie **que ses propres** clients, projets, temps et factures (une Policy par modèle). Le client du freelance ne voit **que la facture** dont il a le lien.

---

## 3. Le parcours complet, de bout en bout

```mermaid
flowchart TD
    A[Le freelance s'inscrit] --> B[Il complète son profil d'entreprise<br/>et relie son compte Stripe]
    B --> C[Il ajoute un client]
    C --> D[Il crée un projet pour ce client]
    D --> E[Il note ses heures sur le projet]
    E --> F[Il crée une facture : les heures non facturées<br/>deviennent des lignes, + lignes libres]
    F --> G{Brouillon correct ?}
    G -- Non --> F
    G -- Oui --> H[Il envoie la facture]
    H --> I[Le client reçoit un courriel :<br/>PDF en pièce jointe + bouton Payer]
    I --> J{Le client paie avant l'échéance ?}
    J -- Oui --> K[Paiement par carte chez Stripe]
    K --> L[Stripe prévient SoloInvoice - webhook]
    L --> M[Facture « Payée »<br/>le freelance est averti]
    J -- Non --> N[Chaque jour, le système cherche<br/>les factures en retard]
    N --> O[Courriel de relance au client]
    O --> J
    J -- Paie autrement --> P[Le freelance marque la facture payée à la main]
    P --> M
```

---

## 4. Les parcours en détail

### 4.1 Inscription et connexion (comme dans Idea)

- Inscription : nom, courriel, mot de passe. Validation : courriel unique, mot de passe d'au moins 8 caractères.
- Connexion, déconnexion, modification de son profil (nom, courriel, mot de passe).
- Quand le courriel change, l'**ancienne** adresse est prévenue.
- Après l'inscription ou la connexion : redirection vers le tableau de bord.
- Plus tard : « mot de passe oublié » (courriel avec lien de réinitialisation).

### 4.2 Profil d'entreprise

Informations qui apparaissent sur chaque facture :
- nom de l'entreprise (obligatoire), adresse, téléphone ;
- **numéro de TPS/TVH** (facultatif) : s'il est rempli, les factures ajoutent la **TVH (HST) de 15 %** (taux du Nouveau-Brunswick) ; s'il est vide (petit fournisseur), aucune taxe ;
- **taux horaire par défaut**, enregistré en cents ;
- **délai de paiement par défaut** (30 jours au départ).

Le **logo** et le **préfixe de numérotation** (par défaut l'année : `2026-001`) arrivent en phase 5, avec les factures.

> **Taxe : Nouveau-Brunswick seulement (décidé le 2026-12-29).** La version 1 est prévue pour un freelance et des clients du Nouveau-Brunswick : une seule taxe, la TVH (HST) de 15 %. Au Canada, le taux dépend en général de la province du client : une facture pour un client d'une autre province n'aurait donc pas le bon taux. Les autres provinces pourront s'ajouter plus tard.

### 4.3 Clients, projets, temps

```mermaid
flowchart LR
    Client -->|a plusieurs| Projet -->|a plusieurs| Temps[Entrée de temps]
    Temps -.->|une fois facturée| Ligne[Ligne de facture]
```

- **Client** : nom, entreprise, courriel (obligatoire : c'est là que partent les factures), téléphone, adresse, notes.
- **Projet** : nom, client, description, **taux horaire** (s'il est vide, on prend celui du profil), statut actif / archivé.
- **Entrée de temps** : projet, date (jamais dans le futur), durée (heures et minutes, 24 h au maximum, enregistrée en minutes), description (obligatoire : elle deviendra une ligne de facture), facturable oui/non.
  Le suivi du temps est **facultatif** (un projet à prix fixe se facture avec une ligne libre) et **déclaratif** : l'application ne contrôle pas les heures notées. C'est le client qui les vérifie, grâce au détail daté sur sa facture.
  Une entrée déjà facturée ne peut plus être modifiée ni supprimée (elle est liée à une ligne de facture).

### 4.4 Créer une facture

1. Le freelance choisit un **client**.
2. SoloInvoice propose les **entrées de temps non facturées** des projets de ce client ; il coche celles à facturer. Chaque entrée devient une ligne : *description — quantité (heures) × taux = montant*. La quantité est arrondie à 2 décimales **avant** le calcul (50 min → 0,83 h × 75 $ = 62,25 $), pour que le client puisse refaire le calcul.
3. Il peut ajouter des **lignes libres** (ex. « Achat d'un nom de domaine — 1 × 25,00 $ »).
4. SoloInvoice calcule : **sous-total**, **TVH**, **total**.
5. Dates : date d'émission (aujourd'hui) et **date d'échéance** (émission + délai par défaut, modifiable).
6. La facture est enregistrée en **brouillon** avec un **numéro unique par freelance** (`2026-001`, `2026-002`…).
7. Le freelance peut **voir le PDF** avant de l'envoyer, et modifier le brouillon autant qu'il veut.

> **Montants en cents.** On stocke `187500` (entier) et on affiche `$1,875.00` (le site est en anglais). Les nombres à virgule (`float`) font des erreurs d'arrondi : à proscrire pour l'argent.

### 4.5 Envoyer la facture

```mermaid
sequenceDiagram
    actor F as Freelance
    participant App as SoloInvoice
    participant Q as File d'attente (jobs)
    participant M as Serveur de courriel
    actor C as Client du freelance

    F->>App: Clique « Envoyer la facture »
    App->>App: Vérifie les droits (Policy) et que la facture est un brouillon
    App->>App: Statut → « Envoyée », date d'envoi, lien secret créé
    App->>Q: Met en file le courriel (job)
    App-->>F: « Facture envoyée » (réponse immédiate)
    Q->>App: Le worker exécute le job
    App->>App: Génère le PDF (dompdf)
    App->>M: Courriel + PDF en pièce jointe + bouton « Payer »
    M->>C: Le client reçoit la facture
```

Pourquoi une **file d'attente** ? Générer un PDF et parler à un serveur de courriel prend quelques secondes ; le freelance n'a pas à attendre. Le job s'en charge en arrière-plan (et réessaie si le serveur de courriel ne répond pas).

### 4.6 Paiement en ligne (Stripe)

```mermaid
sequenceDiagram
    actor C as Client du freelance
    participant App as SoloInvoice
    participant S as Stripe
    actor F as Freelance

    C->>App: Clique « Payer » dans le courriel<br/>(lien secret /invoices/pay/{token})
    App->>App: Facture déjà payée ou annulée ? → on l'affiche, pas de paiement
    App-->>C: Page de la facture + bouton « Payer 1 875,00 $ »
    C->>App: Clique « Payer »
    App->>S: Crée une session de paiement (montant, facture, compte du freelance)
    S-->>App: Adresse de la page de paiement
    App-->>C: Redirection vers checkout.stripe.com
    C->>S: Tape sa carte (chez Stripe, jamais chez nous)
    S-->>C: Redirection vers SoloInvoice « Merci, paiement reçu »
    S->>App: Webhook « paiement réussi » (en coulisses)
    App->>App: Vérifie la signature du webhook
    App->>App: Enregistre le paiement, facture → « Payée »
    App->>F: Courriel « Votre facture 2026-001 a été payée »
```

- **La carte n'est jamais tapée sur SoloInvoice** : Stripe gère la sécurité bancaire (PCI), 3D Secure et la fraude.
- **Seul le webhook** fait passer la facture à « Payée » (le client peut fermer l'onglet avant la page « Merci »).
- **L'argent va au freelance**, pas à SoloInvoice : chaque freelance relie son propre compte Stripe une fois (**Stripe Connect**, comptes « Express »), et les paiements de ses clients arrivent directement chez lui.
- En **mode test**, on paie avec des cartes fictives (ex. `4242 4242 4242 4242`) : aucun argent réel.
- Le lien secret contient un **jeton aléatoire** (UUID) : impossible à deviner, contrairement à `/invoices/12`.

### 4.7 Relances automatiques

```mermaid
sequenceDiagram
    participant P as Planificateur (chaque jour à 9 h)
    participant App as SoloInvoice
    participant Q as File d'attente
    actor C as Client du freelance

    P->>App: Lance la commande des relances
    App->>App: Cherche les factures « Envoyées »<br/>dont l'échéance est dépassée
    loop Pour chaque facture à relancer
        App->>Q: Met en file un courriel de relance
        Q->>C: « Rappel : la facture 2026-001 est en retard »
        App->>App: Note la relance (date, numéro de relance)
    end
```

Règles proposées (modifiables) :
- relance à **J+3**, **J+10** et **J+20** après l'échéance, **3 relances au maximum** ;
- jamais deux relances le même jour pour une même facture ;
- une facture payée ou annulée n'est **jamais** relancée.

### 4.8 Tableau de bord du freelance

- Montant **en attente** (factures envoyées non payées), montant **en retard**, montant **encaissé** ce mois-ci.
- Dernières factures et leur statut, heures non facturées.

### 4.9 Administration (plus tard)

- Liste des freelances inscrits, nombre de factures, montants encaissés via la plateforme.
- Accès réservé au rôle administrateur (colonne `is_admin` sur `users` + Gate).

---

## 5. La vie d'une facture (diagramme d'états)

```mermaid
stateDiagram-v2
    state "Brouillon" as Brouillon
    state "Envoyée" as Envoyee
    state "En retard" as EnRetard
    state "Payée" as Payee
    state "Annulée" as Annulee

    [*] --> Brouillon: Création
    Brouillon --> Brouillon: Modification
    Brouillon --> Envoyee: Envoi par courriel
    Brouillon --> [*]: Suppression (brouillon seulement)
    Envoyee --> EnRetard: Échéance dépassée
    EnRetard --> EnRetard: Relance (3 max)
    Envoyee --> Payee: Paiement Stripe ou manuel
    EnRetard --> Payee: Paiement Stripe ou manuel
    Envoyee --> Annulee: Annulation
    EnRetard --> Annulee: Annulation
    Payee --> [*]
    Annulee --> [*]
```

- **Brouillon** : seul état modifiable et supprimable. Pas de lien de paiement.
- **Envoyée** : le contenu est figé (une facture envoyée ne se modifie plus : on l'annule et on en refait une).
- **En retard** : ce n'est **pas** une valeur enregistrée, c'est un calcul : « envoyée **et** échéance dépassée ». Ainsi, aucune tâche n'a besoin de « faire passer » la facture en retard.
- En base, le statut est un **enum PHP** : `Draft`, `Sent`, `Paid`, `Cancelled` (libellés anglais affichés via une méthode `label()`, comme `IdeaStatus` dans Idea).

---

## 6. Les données (diagramme entité-relation)

```mermaid
erDiagram
    users ||--o{ clients : "possède"
    users ||--o{ projects : "possède"
    users ||--o{ invoices : "émet"
    clients ||--o{ projects : "a"
    clients ||--o{ invoices : "reçoit"
    projects ||--o{ time_entries : "contient"
    invoices ||--o{ invoice_lines : "contient"
    invoice_lines |o--o{ time_entries : "facture"
    invoices ||--o{ payments : "reçoit"
    invoices ||--o{ invoice_reminders : "relancée par"

    users {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_admin
        string business_name
        text address
        string phone "nullable"
        string logo_path "nullable, phase 5"
        string tax_number "numéro de TPS/TVH, nullable = pas de taxe"
        int default_hourly_rate "en cents"
        int default_payment_days "ex. 30"
        string invoice_prefix "ex. 2026, phase 5"
        string stripe_account_id "Stripe Connect"
    }
    clients {
        bigint id PK
        bigint user_id FK
        string name
        string slug "unique par utilisateur"
        string company
        string email
        string phone
        text address
        text notes
    }
    projects {
        bigint id PK
        bigint user_id FK
        bigint client_id FK
        string name
        string slug "unique par utilisateur"
        text description
        int hourly_rate "en cents, nullable"
        string status "active, archived"
    }
    time_entries {
        bigint id PK
        bigint user_id FK
        bigint project_id FK
        bigint invoice_line_id FK "nullable = non facturée"
        date worked_on
        int minutes
        string description
        boolean billable
    }
    invoices {
        bigint id PK
        bigint user_id FK
        bigint client_id FK
        string number "2026-001, unique par user"
        string status "draft, sent, paid, cancelled"
        uuid public_token UK "lien secret, phase 6"
        date issued_on
        date due_on
        int subtotal "en cents"
        int tax_rate "en %, 15 ou 0, recopié à la création"
        int tax "TVH, en cents"
        int total "en cents"
        text notes
        datetime sent_at "phase 6"
        datetime paid_at "phase 7"
    }
    invoice_lines {
        bigint id PK
        bigint invoice_id FK
        date worked_on "date du travail, recopiée ; null = ligne libre"
        string description
        decimal quantity "heures ou unités"
        int unit_price "en cents"
        int amount "en cents"
        int position
    }
    payments {
        bigint id PK
        bigint invoice_id FK
        string method "stripe, manual"
        string stripe_checkout_session_id
        string stripe_payment_intent_id
        int amount "en cents"
        datetime paid_at
    }
    invoice_reminders {
        bigint id PK
        bigint invoice_id FK
        int number "1, 2 ou 3"
        datetime sent_at
    }
```

Notes :
- `user_id` est présent sur presque toutes les tables : c'est ce qui permet de **ne montrer à chacun que ses données** (et de créer via la relation : `$user->clients()->create(...)`).
- Les montants d'une facture sont **recopiés** dans ses lignes au moment de la création : si le taux horaire change plus tard, les anciennes factures ne bougent pas.
- Supprimer un client qui a des factures est **interdit** (on garde l'historique comptable).

---

## 7. L'architecture du code

```mermaid
flowchart TD
    N[Navigateur] -->|requête HTTP| R[routes/web.php]
    R --> MW[Middleware<br/>auth, guest]
    MW --> CT[Contrôleur mince<br/>app/Http/Controllers]
    CT --> FR[FormRequest<br/>validation]
    CT --> PO[Policy<br/>« est-ce bien à lui ? »]
    CT --> AC[Action<br/>app/Actions : la logique métier]
    AC --> MO[Modèles Eloquent<br/>app/Models]
    MO --> DB[(MySQL)]
    AC --> JB[Jobs / Mails<br/>file d'attente]
    JB --> PDF[PDF dompdf]
    JB --> MAIL[Courriel]
    AC --> SS[Service Stripe<br/>app/Services/Stripe]
    SS <--> STRIPE[(Stripe)]
    STRIPE -->|webhook| WH[Contrôleur webhook]
    WH --> AC
    SCH[Planificateur<br/>routes/console.php] --> CMD[Commande des relances]
    CMD --> AC
    CT --> V[Vue Blade<br/>composants comme Idea]
    V --> N
```

Rappel du rôle de chaque couche (règles du `CLAUDE.md`) :
- **Contrôleur** : reçoit la requête, vérifie les droits, appelle une Action, renvoie une réponse. Rien d'autre.
- **FormRequest** : valide les données envoyées.
- **Policy** : vérifie que l'élément appartient bien au freelance connecté.
- **Action** : fait le travail (`CreateInvoice::handle()`), sans rien savoir de HTTP. Réutilisable par le contrôleur, la commande des relances ou le webhook.
- **Job / Mail** : le travail lent, en arrière-plan.

Les cas simples (comptes) restent dans le contrôleur, comme dans Idea.

---

## 8. Les fichiers à créer, fonctionnalité par fonctionnalité

### Phase 0 — Page d'accueil ✅ (faite)
`resources/views/home.blade.php`, `components/layout/*`, `components/logo.blade.php`, `components/theme-toggle.blade.php`, `components/home/feature-card.blade.php`, tests `HomePageTest`, `ThemeToggleTest`.

### Phase 1 — Comptes, version simple (comme dans Idea) ✅ (faite)
| Type | Fichiers |
|---|---|
| Contrôleurs | `RegisteredUserController` (create, store), `SessionsController` (create, store, destroy), `ProfileController` (edit, update) |
| Validation | `RegisterUserRequest`, `LoginRequest` ; le profil est validé dans son contrôleur, comme dans Idea |
| Notification | `EmailChanged` (prévient l'ancienne adresse) |
| Adresses | `/register`, `/login`, `/logout`, `/profile`, `/dashboard` |
| Vues | `auth/register`, `auth/login`, `profile/edit`, `dashboard` ; composants `form/form`, `form/field`, `form/error` |
| Tests | `RegistrationTest`, `LoginTest`, `EditProfileTest` |

**Améliorations pour plus tard, une notion à la fois** : mot de passe oublié, limite du nombre d'essais (`throttle`), classes Action pour les comptes, site en français (`lang/fr`).

### Phase 2 — Profil d'entreprise ✅ (faite)
| Type | Fichiers |
|---|---|
| Migration | ajoute à `users`, par une **nouvelle** migration (`Schema::table`) : `business_name`, `address`, `phone`, `tax_number`, `default_hourly_rate`, `default_payment_days` ; chaque colonne est `nullable` ou a une valeur par défaut, pour les comptes déjà créés |
| Contrôleur | `BusinessController` (edit, update) |
| Validation | `BusinessRequest` |
| Adresse | `/business` |
| Vues | `business/edit`, composant `layout/nav-link` (bouton de la page actuelle en vert) |
| Tests | `EditBusinessTest`, `NavigationTest` |

### Phase 3 — Clients ✅ (faite)
| Type | Fichiers |
|---|---|
| Modèle | `Client` + migration + factory |
| Contrôleur | `ClientController` (index, show, store, update, destroy) |
| Action | `GenerateClientSlug` : l'adresse d'un client vient de son nom (`/clients/marie-cormier`, puis `-2` en cas de doublon chez le même utilisateur) |
| Validation / Droits | `ClientRequest` (le même pour créer et modifier), `ClientPolicy` |
| Vues | `client/index`, `client/show`, `components/modal`, `components/client/modal-form`, `components/client/detail` |
| Pages d'erreur | `errors/404`, `403`, `419`, `500`, `components/error-page`, `Route::fallback` |

Le client d'un autre utilisateur donne une **404** (pas une 403) : un nom se devine, et une 403 révélerait que ce client existe.

### Phase 4 — Projets et suivi du temps ✅ (faite)
Étapes : 1. créer et voir des projets ✅ ; 2. modifier, archiver, supprimer un projet ✅ ; 3. noter son temps ✅ ; 4. corriger ou supprimer du temps ✅.

| Type | Fichiers |
|---|---|
| Modèles | `Project`, `TimeEntry` + migrations + factories ; enum `ProjectStatus` |
| Contrôleurs / Actions | `ProjectController`, `ProjectStatusController` (archiver / restaurer), `TimeEntryController`, `CreateProject`, `UpdateProject`, `GenerateProjectSlug`, `LogTime`, `UpdateTimeEntry` |
| Validation / Droits | `ProjectRequest`, `TimeEntryRequest`, `ProjectPolicy`, `TimeEntryPolicy` |
| Vues | `project/index`, `project/show` (avec la liste du temps), `components/project/modal-form`, `components/form/select`, `components/form/checkbox`, `components/status-label`, `time-entry/create`, `time-entry/edit`, `components/time-entry/form`, `components/time-entry/item` ; des **pages séparées** pour noter et corriger le temps (pas de fenêtre : une erreur dans un formulaire ouvrirait aussi celui du projet) |

- L'adresse d'un projet vient de son nom (`/projects/website-redesign`), comme pour les clients ; le projet d'un autre utilisateur donne une **404**.
- Un client qui a des projets ne peut pas être supprimé. Un projet qui contient du temps ne peut pas être supprimé : on l'archive.
- La liste `/projects` montre les projets **actifs** par défaut ; les filtres `?status=archived` et `?status=all` montrent les autres. Un projet archivé reste visible, modifiable et supprimable, et on peut le restaurer.
- Pas de nouveau temps sur un projet archivé, et son temps ne peut être ni corrigé ni supprimé : il faut d'abord restaurer le projet.
- Une entrée de temps se corrige à `/time-entries/{id}/edit` ; elle ne change jamais de projet (la supprimer et la noter sur le bon projet).
- Tous les formulaires du site sont protégés contre le double envoi (double clic), par un petit module JavaScript.
- La colonne `invoice_line_id` de `time_entries` s'ajoute en phase 5, avec la table des lignes de facture.
- L'application utilise le fuseau `America/Moncton`, pour que « aujourd'hui » soit juste le soir. Un fuseau par utilisateur pourra venir plus tard.

### Phase 5 — Factures et PDF
Étapes : 1. créer une facture à partir du temps, la voir et voir la liste ; 2. lignes libres, modifier et supprimer un brouillon ; 3. PDF ; 4. logo et préfixe de numérotation.

| Type | Fichiers |
|---|---|
| Migration | `logo_path` et `invoice_prefix` sur `users` ; `invoice_line_id` sur `time_entries` |
| Modèles | `Invoice`, `InvoiceLine` + migrations + factories ; enum `InvoiceStatus` |
| Actions | `CreateInvoice`, `UpdateInvoice`, `CalculateInvoiceTotals`, `NextInvoiceNumber` |
| Contrôleurs | `InvoiceController`, `InvoicePdfController` |
| Validation / Droits | `StoreInvoiceRequest`, `UpdateInvoiceRequest`, `InvoicePolicy` |
| Vues | `invoice/index`, `invoice/create`, `invoice/edit`, `invoice/show`, `pdf/invoice` (gabarit du PDF), `components/status-label` |

- Le taux de taxe, le taux horaire et les montants sont recopiés dans la facture : un changement de tarif ne modifie pas une ancienne facture.
- Une entrée de temps facturée ne peut être ni modifiée, ni supprimée, ni facturée deux fois. Supprimer le brouillon la rend de nouveau facturable.
- Le temps non facturé d'un projet archivé reste facturable.
- Les heures d'un projet sans taux horaire (ni sur le projet, ni dans le profil) sont affichées, mais ne peuvent pas être cochées.
- Sans nom d'entreprise, il faut d'abord compléter le profil d'entreprise.
- L'annulation arrive en phase 6 : on n'annule qu'une facture envoyée. Un brouillon se supprime.

### Phase 6 — Envoi par courriel (file d'attente)
| Type | Fichiers |
|---|---|
| Actions | `SendInvoice`, `CancelInvoice` |
| Mail | `InvoiceMail` (avec le PDF en pièce jointe) + vue `mail/invoice` |
| Contrôleur | `SendInvoiceController` |
| Config | `QUEUE_CONNECTION=database` (déjà en place), worker de file d'attente |

### Mise en ligne — après la phase 6
SoloInvoice est d'abord un **projet de portfolio**. On le met en ligne dès que le parcours principal est complet (du client à la facture envoyée) ; les phases suivantes s'ajoutent ensuite.
- **Page d'accueil** : annoncer que l'application est faite pour les freelances du Nouveau-Brunswick (« Built for freelancers in New Brunswick »). Les inscriptions ne sont pas bloquées pour les autres.
- **Compte de démonstration** déjà rempli (clients, projets, heures, factures), pour découvrir l'application sans s'inscrire.
- L'hébergement et l'accès au compte de démonstration restent à décider à ce moment-là.

### Phase 7 — Paiement en ligne (Stripe Connect)
| Type | Fichiers |
|---|---|
| Migration / Modèle | `stripe_account_id` sur `users`, modèle `Payment` + migration |
| Services / Actions | `StripeConnectService`, `CreateCheckoutSession`, `MarkInvoiceAsPaid` |
| Contrôleurs | `StripeConnectController` (relier son compte), `PublicInvoiceController` (page du lien secret), `CheckoutController`, `StripeWebhookController` |
| Mail | `InvoicePaidMail` (au freelance) |
| Outils | compte Stripe en mode test, Stripe CLI pour recevoir les webhooks en local |

### Phase 8 — Relances automatiques
| Type | Fichiers |
|---|---|
| Modèle | `InvoiceReminder` + migration |
| Commande / Action | `SendOverdueReminders` (commande artisan), `SendInvoiceReminder` |
| Mail | `InvoiceReminderMail` |
| Planificateur | `routes/console.php` : la commande chaque jour à 9 h |

### Phase 9 — Tableau de bord, puis administration
`DashboardController` (statistiques du freelance), `Admin\UserController` + Gate `admin`.

---

## 9. Notions nouvelles par phase (par rapport à Idea)

Chaque notion nouvelle est expliquée et validée avant d'être codée.

| Phase | Ce qu'on apprend |
|---|---|
| 1 | Rien de nouveau : mêmes notions que dans Idea |
| 2 | Ajouter des colonnes à une table existante, argent en cents |
| 3–4 | Relations en cascade (client → projets → temps), enums de statut, calculs de durée |
| 5 | Numérotation unique (`lockForUpdate`), quantités à virgule (`decimal`), **génération de PDF** |
| 6 | **Mails** (Mailable), **files d'attente** et jobs, worker |
| 7 | **Stripe** : Checkout, **Connect**, **webhooks** et vérification de signature, URL avec jeton secret |
| 8 | **Planificateur** (scheduler), commandes artisan |
| 9 | Requêtes d'agrégation (sommes, regroupements), rôles et Gates |
| Plus tard | Réinitialisation de mot de passe, limite du nombre d'essais, site en français |

---

## 10. Hors du périmètre (pour l'instant)

- Plusieurs devises (tout est en **$ CA**).
- Clients hors du Nouveau-Brunswick : autres taux de taxe selon la province (TPS, TVH, TVQ, TVP).
- Paiements partiels, acomptes, factures récurrentes, notes de crédit.
- Plusieurs utilisateurs par entreprise.
- Application mobile.
