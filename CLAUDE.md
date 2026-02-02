# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**My Sport Book** est une application Laravel de gestion de club sportif avec système de compétitions.

Stack technique :
- **Laravel 10** - Backend PHP
- **Filament 3** - Panels admin et utilisateur
- **Livewire 3** - Composants réactifs
- **Tailwind CSS** - Styling
- **DomPDF** - Génération de PDFs

## Architecture

```
/ (Redirige vers /app)
├── /app - Panel utilisateur (gestion du club)
├── /admin - Administration globale
```

## Architecture Dual-Panel (Filament)

### Panel App (`/app`) - Utilisateurs (gestionnaires de club)
- **Provider** : `app/Providers/Filament/AppPanelProvider.php`
- **Resources** : `app/Filament/App/Resources/`
- Inscription, connexion, profil
- Gestion des membres, saisons, cotisations, casiers
- Gestion des compétitions, équipes, matchs

### Panel Admin (`/admin`) - Super administrateurs
- **Provider** : `app/Providers/Filament/AdminPanelProvider.php`
- **Resources** : `app/Filament/Admin/Resources/`
- Middleware `EnsureUserIsAdmin` (vérifie `is_admin = true`)
- Gestion de tous les utilisateurs, langues

## Modèle Freemium

### Plans (`app/Enums/Plan.php`)
- **FREE** : Fonctionnalités de base
- **CLUB** : 14.99€/mois - Fonctionnalités club
- **PRO** : 19.99€/mois - Toutes les fonctionnalités

## Modèles Principaux

### Member - Membres du club
```php
'first_name', 'last_name', 'email', 'phone',
'birth_date', 'sport', 'position',
'is_licensed', 'license_number', 'license_expiry',
'has_locker', 'locker_number', 'has_member_card',
'is_active', 'rating' // Note/classement du joueur
```

### Season - Saisons
```php
'name', 'start_date', 'end_date', 'is_current'
// Par défaut: 1er janvier - 31 décembre de l'année en cours
```

### Subscription - Cotisations
```php
'member_id', 'season_id', 'amount', 'amount_paid',
'status', // 'pending', 'partial', 'paid'
'includes_license', 'includes_locker', 'includes_card',
'license_number'
```

### Locker - Casiers
```php
'user_id', 'number', 'location', 'member_id'
// Gestion de l'inventaire des casiers et attribution aux membres
```

### Terrain - Terrains de jeu
```php
'user_id', 'name', 'description', 'is_active', 'sort_order'
// Gestion des terrains pour les compétitions
```

### Competition - Compétitions
```php
'user_id', 'name', 'type', 'format', 'status',
'date', 'registration_fee', 'prize_pool',
'max_teams', 'poules_count'
```

**Types** (`app/Enums/CompetitionType.php`) :
- `CONCOURS` - Concours
- `CHAMPIONNAT` - Championnat
- `COUPE` - Coupe
- `AMICAL` - Match amical

**Formats** (`app/Enums/CompetitionFormat.php`) :
- `SOLO` - 1v1 (1 joueur par équipe)
- `DOUBLETTE` - 2v2 (2 joueurs par équipe)
- `TRIPLETTE` - 3v3 (3 joueurs par équipe)

**Statuts** (`app/Enums/CompetitionStatus.php`) :
- `DRAFT` - Brouillon
- `IN_PROGRESS` - En cours
- `COMPLETED` - Terminée
- `CANCELLED` - Annulée

### CompetitionTeam - Équipes de compétition
```php
'competition_id', 'team_number', 'name',
'member1_id', 'member2_id', 'member3_id', // Selon le format
'poule_number', // Numéro de poule assignée
'registration_fee_paid', 'amount_paid',
'wins', 'losses', 'points_for', 'points_against'
```

### CompetitionMatch - Matchs
```php
'competition_id', 'team1_id', 'team2_id',
'round', // Numéro de partie
'match_number', 'phase', 'poule_number',
'team1_score', 'team2_score', 'winner_team_id',
'terrain_id', 'terrain', 'status', 'notes'
```

**Phases disponibles** :
- `poules` - Phase de poules
- `32eme`, `16eme`, `8eme` - Tours éliminatoires
- `quart` - Quarts de finale
- `demi` - Demi-finales
- `petite_finale` - Petite finale
- `finale` - Finale

## Système de Compétitions

### Génération de Matchs

Le système supporte plusieurs modes de génération :

1. **Tous contre tous** (Beta) : Chaque équipe joue contre toutes les autres
2. **Élimination directe** (Beta) : Matchs à élimination directe
3. **Par poules automatique** : Distribution automatique des équipes en poules équilibrées (algorithme serpentin basé sur le rating)
4. **Par poules manuel** : Attribution manuelle des équipes aux poules

### Algorithme Round-Robin

Pour les matchs par poules, un algorithme round-robin (méthode du cercle) est utilisé :
- Chaque équipe ne joue qu'une seule fois par partie (round)
- Les équipes d'une même poule ne jouent qu'entre elles
- Distribution équitable des matchs

### Attribution des Terrains

- Attribution manuelle par match
- Attribution automatique lors de la génération (option)
- Un terrain ne peut être utilisé qu'une fois par partie
- Rotation circulaire si plus de matchs que de terrains

### Impression PDF

Routes pour l'export PDF :
- `/competition/{id}/print-partie/{numero}` - Imprimer une partie
- `/competition/{id}/print-poule/{numero}` - Imprimer une poule avec classement

## Pages Principales

### Members (`/app/members`)
- Liste et gestion des membres
- Formulaire avec onglets : Identité, Contact, Sport, Équipement
- Export PDF des membres

### Seasons (`/app/seasons`)
- Gestion des saisons sportives
- Sous-page pour voir les cotisations d'une saison
- Relation Manager pour gérer les cotisations par saison

### Lockers (`/app/lockers`)
- Inventaire des casiers disponibles
- Génération en masse de casiers
- Attribution/libération aux membres

### Terrains (`/app/terrains`)
- Gestion des terrains de jeu
- Ordre d'affichage personnalisable
- Activation/désactivation

### Competitions (`/app/competitions`)
- Création et gestion des compétitions
- Onglets : Informations, Équipes, Matchs
- Relation Managers : TeamsRelationManager, MatchesRelationManager

### Competition History (`/app/competition-histories`)
- Historique des compétitions terminées
- Archivage automatique avec statistiques

### Licensed Members (`/app/licensed-members`)
- Rapport des membres licenciés
- Historique des licences par saison

### Transactions (`/app/transactions`)
- Suivi des paiements (cotisations, inscriptions)
- Export des transactions

### Budget (`/app/budget`)
- Page de gestion budgétaire

### Settings (`/app/settings`)
- Configuration des prix par défaut (licence, casier, carte)

## Configuration (.env)

```env
# Application
APP_NAME="My Sport Book"
APP_URL=http://localhost

# Base de données
DB_DATABASE=mysportbook
DB_USERNAME=root
DB_PASSWORD=

# Email
MAIL_MAILER=log  # ou smtp, sendmail en production

# Contact
CONTACT_EMAIL=contact@example.com
```

## Commandes Utiles

```bash
# Développement
php artisan serve              # Serveur dev
npm run dev                    # Vite watch

# Base de données
php artisan migrate            # Migrations
php artisan db:seed --class=LanguageSeeder  # Langues initiales

# Cache (après modif .env)
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

## Patterns Importants

### Nom de l'app dynamique
```php
config('app.name')  // Toujours utiliser au lieu de "My Sport Book" en dur
```

### Vérification admin
```php
auth()->user()->isAdmin()  // Vérifie is_admin = true
```

### Saison courante
```php
$user->currentSeason()  // Retourne la saison avec is_current = true
```

### Calcul cotisation
Le montant de cotisation est calculé automatiquement basé sur :
- `includes_license` + prix licence par défaut de l'utilisateur
- `includes_locker` + prix casier par défaut
- `includes_card` + prix carte membre par défaut

### Frais d'inscription compétition
Le frais d'inscription est multiplié par la taille de l'équipe selon le format :
- Solo : x1
- Doublette : x2
- Triplette : x3

### Équipes par poule
```php
$competition->getTeamsByPoule()  // Retourne les équipes groupées par poule
$competition->generatePoules($count)  // Génère les poules automatiquement
```

## Routes Principales

```
GET  /                    # Redirige vers /app
GET  /app/*               # Panel utilisateur (Filament)
GET  /admin/*             # Panel admin (Filament)
GET  /lang/{locale}       # Changer de langue
POST /email/verification-notification  # Renvoyer email vérification
GET  /members/export-pdf  # Export PDF membres
GET  /transactions/export # Export transactions
GET  /competition/{id}/print-partie/{partie}  # PDF partie
GET  /competition/{id}/print-poule/{poule}    # PDF poule
```

## Fichiers Clés pour les Compétitions

- `app/Models/Competition.php` - Modèle principal
- `app/Models/CompetitionTeam.php` - Équipes
- `app/Models/CompetitionMatch.php` - Matchs
- `app/Filament/App/Resources/CompetitionResource.php` - Resource Filament
- `app/Filament/App/Resources/CompetitionResource/RelationManagers/TeamsRelationManager.php` - Gestion équipes
- `app/Filament/App/Resources/CompetitionResource/RelationManagers/MatchesRelationManager.php` - Gestion matchs
- `app/Http/Controllers/CompetitionPrintController.php` - Export PDF
- `resources/views/pdf/competition-partie.blade.php` - Template PDF partie
- `resources/views/pdf/competition-poule.blade.php` - Template PDF poule

## Traductions

Les fichiers de traduction sont dans `lang/fr/` et `lang/en/` :
- `app.php` - Traductions générales de l'application
- `sport.php` - Traductions spécifiques au sport et compétitions

## Notes de Développement

1. **Dark mode** : Activé via `->darkMode(true)` dans AppPanelProvider
2. **Redirection post-login** : Vers MemberResource (liste des membres)
3. **Traductions** : Utiliser `__('app.key')` ou `__('sport.key')` pour les textes traduisibles
4. **Couleur primaire** : Emerald (vert)
5. **Pagination par défaut** : 25 éléments par page pour les matchs
6. **Fonctionnalités Beta** : "Générer les matchs" et "Créer" (match manuel) sont en beta
