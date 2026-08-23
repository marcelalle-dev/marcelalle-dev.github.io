# Portfolio - ALLE Sourou Marcel

Site portfolio personnel : frontend statique (HTML5 / CSS3 / JavaScript vanilla)
+ espace d'administration PHP 8 / MySQL (PDO), compatible hébergement mutualisé
type ByetHost.

- Site public : https://portfoliomarcel.byethost6.com
- Administration : https://portfoliomarcel.byethost6.com/admin/

---

## 1. Architecture

```
portfolio/
│
├── index.html, a-propos.html, competences.html, parcours.html,
│   services.html, projets.html, contact.html, mentions-legales.html,
│   index_cv.html            → pages publiques (statiques)
│
├── style.css                → design system global (thèmes clair/sombre)
├── pages.css                → styles des sous-pages
├── style_cv.css             → CV en ligne
├── main.js                  → thème, menu, animations, newsletter
│
├── config/
│   ├── config.php           → ⚠️ identifiants MySQL (à ne jamais versionner)
│   ├── database.php         → connexion PDO (singleton)
│   └── .htaccess            → accès direct interdit
│
├── includes/
│   ├── functions.php        → session, CSRF, uploads sécurisés, helpers
│   └── .htaccess
│
├── database/
│   ├── schema.sql           → structure + données initiales
│   └── .htaccess
│
├── admin/
│   ├── admin.css            → design du dashboard
│   ├── setup.php            → création du 1er compte (auto-verrouillé)
│   ├── login.php / logout.php
│   ├── index.php            → vue générale (stats réelles)
│   ├── partials/            → header + footer du dashboard
│   ├── projects/            → CRUD projets (+ upload couverture)
│   ├── skills/              → CRUD compétences + catégories
│   ├── experiences/         → CRUD parcours (formations / expériences / projets)
│   ├── services/            → CRUD services
│   └── settings/            → contenu du site, réseaux sociaux, mot de passe
│
├── uploads/                 → images envoyées (non exécutables)
├── cv_alle_marcel.pdf       → CV téléchargeable
├── robots.txt · sitemap.xml
└── README.md
```

## 2. Prérequis

- PHP 8.0+ (PDO_mysql, fileinfo)
- MySQL 5.7+ / MariaDB 10.3+
- Apache avec mod_rewrite (facultatif) et prise en charge des .htaccess

## 3. Installation sur ByetHost (ou équivalent)

1. **Créer la base MySQL** dans le panneau ByetHost (vue *MySQL Databases*).
   Notez : hôte, nom de base, utilisateur, mot de passe.
2. **Importer le schéma** : ouvrir phpMyAdmin → sélectionner la base →
   onglet *Importer* → fichier `database/schema.sql` → Exécuter.
   Les tables sont créées avec les données initiales (projets réels,
   compétences, parcours, services, réseaux sociaux).
3. **Configurer** `config/config.php` :
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `BASE_URL` (URL du site, sans slash final)
4. **Envoyer les fichiers** par FTP (FileZilla) dans `htdocs/` (ou `www/`).
   Ne pas envoyer ce README ni les fichiers de travail inutiles.
5. **Créer le compte admin** : visiter `https://votre-domaine/admin/setup.php`,
   définir identifiant + mot de passe (10 caractères minimum).
   La page se désactive dès qu'un compte existe.
6. **Tester** :
   - le site public s'affiche ;
   - `/admin/login.php` accepte vos identifiants ;
   - la création d'un projet de test avec une image (upload).

## 4. Sécurité - ce qui est en place

- PDO + requêtes préparées partout (aucune concaténation SQL).
- Mots de passe : `password_hash()` / `password_verify()` (bcrypt).
- Session : cookie HttpOnly + SameSite=Lax, expiration après 1 h
  d'inactivité, `session_regenerate_id()` à la connexion.
- CSRF : jeton obligatoire sur tous les formulaires POST.
- Anti brute-force : blocage 5 minutes après 5 tentatives.
- Uploads : MIME réel vérifié (finfo), extensions JPG/PNG/WebP uniquement,
  4 Mo max, noms aléatoires, exécution PHP interdite dans `/uploads/`.
- `config/`, `includes/`, `database/` protégés par .htaccess.
- `robots.txt` interdit l'indexation de `/admin/`.

⚠️ **Règles absolues**
- Ne versionnez jamais `config/config.php` avec de vrais identifiants.
- Aucun mot de passe dans le dépôt Git, aucun token dans le code.
- Changez le mot de passe admin si vous l'avez communiqué un jour.

## 5. Maintenance courante

| Besoin | Où |
|---|---|
| Ajouter/modifier un projet | Admin → Projets |
| Ajouter une compétence | Admin → Compétences |
| Mettre à jour le parcours | Admin → Parcours |
| Modifier les textes d'accueil / contacts | Admin → Réglages |
| Ajouter un réseau social | Admin → Réglages |
| Changer le mot de passe | Admin → Réglages |

## 6. Évolutions prévues (phase 2)

- Génération dynamique des pages publiques depuis MySQL (les pages HTML
  actuelles restent la référence visuelle).
- Sitemap dynamique (`sitemap.php`) incluant les projets publiés.
- Galerie d'images par projet (lightbox).
