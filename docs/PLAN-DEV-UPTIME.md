# Plan de développement – Application d’uptime monitoring (seaMonitor)

## 0. Décisions arrêtées (2025-03-14)

| Sujet | Décision |
|-------|----------|
| **Multi-tenant V1** | Un ou plusieurs users = chacun ne voit que ses monitors (pas d’équipes en V1). |
| **Base de données** | MariaDB (dev et prod), compatible MySQL. |
| **Authentification** | Login / register maison (pas Breeze/Jetstream/Fortify). |
| **Hébergement** | Laravel + Redis + workers sur un même serveur (ISPConfig). |
| **Rétention des checks** | Paramétrable dans Laravel ; défaut 3–6 mois, configurable (config + éventuellement par user plus tard). |
| **Notifications V1** | Email uniquement ; autres canaux (Slack, webhook, etc.) en évolution ultérieure. |
| **Nom du projet** | **seaMonitor** (proposé). Alternatives : UpWatch, Pingwall, CeyMonitor. |

---

## 1. Vision et objectifs

- Application type Pulsetic / UptimeRobot / Uptime Kuma.
- Monitoring d’URLs (sites, APIs) et éventuellement serveurs (ping, port).
- Cible : **500+ monitors**, intervalle **5 minutes** (ou moins), sans surcharger le serveur.
- Stack : **Laravel 12** + **Blade** + **Vanilla JS** + **Bootstrap 5** + **Redis** (queue).
- Évolutif : pouvoir **basculer** l’exécution des checks entre **jobs Laravel** et un **service Go** via configuration, sans réécrire le reste.

---

## 2. Stack et prérequis

| Composant        | Choix        | Rôle |
|------------------|-------------|------|
| Backend          | Laravel 12  | App web, auth, CRUD, API, scheduling |
| Queue            | Redis       | File des checks à exécuter |
| Frontend         | Blade + Vanilla JS, Bootstrap 5 | Pas de jQuery |
| Exécuteur checks | Laravel jobs (puis Go optionnel) | Abstraction par interface |
| Base de données  | MariaDB (MySQL-compatible) | Monitors, résultats, users, alertes |

---

## 3. Architecture cible

### 3.1 Rôle des composants

- **Laravel**  
  - Gestion des monitors (CRUD), utilisateurs, équipes éventuelles.  
  - Planification : cron (scheduler) qui détermine **quels** monitors doivent être checkés et appelle l’abstraction “runner”.  
  - Ne fait pas les requêtes HTTP lui-même en production si on utilise Go ; sinon dispatch des jobs vers Redis.  
  - Stockage des résultats (table unique), alertes, status pages, tableaux de bord.

- **Runner abstrait (interface)**  
  - `MonitorCheckRunnerInterface` : `dispatch(Monitor $monitor)` et/ou `dispatchBatch(iterable $monitors)`.  
  - Implémentations :  
    - `LaravelQueueCheckRunner` → `CheckMonitorJob::dispatch($monitor)` vers Redis.  
    - `GoServiceCheckRunner` → envoi du même payload vers Redis (queue consommée par Go) ou API HTTP Go.  
  - Choix via config : `MONITOR_CHECK_RUNNER=laravel` | `go`.

- **Exécution réelle des checks**  
  - **Laravel** : workers `queue:work redis` exécutent `CheckMonitorJob` (Guzzle, une requête par job).  
  - **Go** (futur) : worker(s) qui consomment la même queue (ou reçoivent via API), font les requêtes en parallèle, écrivent dans la **même** table de résultats.

- **Résultats**  
  - Une seule table (ex. `monitor_checks` ou `check_results`) : `monitor_id`, `status` (up/down), `response_time`, `status_code`, `checked_at`, etc.  
  - Peu importe qui a exécuté le check (Laravel ou Go), le reste de l’app lit toujours cette table.

### 3.2 Flux de données (résumé)

```
[Scheduler Laravel] chaque minute
    → Récupère les monitors avec next_check_at <= now()
    → MonitorCheckRunnerInterface::dispatchBatch($monitors)
        → si laravel : CheckMonitorJob::dispatch($m)->delay($stagger) pour chaque $m
        → si go     : push même payload vers queue Redis (ou POST API Go)
[Workers]
    → Laravel : php artisan queue:work → CheckMonitorJob → HTTP request → écrit monitor_checks
    → Go      : consomme queue (ou reçoit API) → HTTP requests parallèles → écrit monitor_checks
[App]
    → Dashboard, alertes, status page lisent toujours la table monitor_checks (+ monitors)
```

---

## 4. Modèle de données (proposition)

### 4.1 Tables principales

- **users**  
  - Laravel standard (auth).

- **monitors**  
  - `id`, `user_id`, `name`, `type` (http, ping, port, keyword…), `target` (URL ou host), `interval_minutes`, `next_check_at`, `last_checked_at`, `status` (up/down/unknown), `created_at`, `updated_at`.  
  - Optionnel : `expected_status_code`, `expected_keyword`, `timeout_seconds`, `retries`, etc.  
  - V1 : un user = ses monitors uniquement (pas de team_id).

- **monitor_checks** (résultats bruts)  
  - `id`, `monitor_id`, `status` (up/down), `response_time_ms`, `status_code`, `error_message` (nullable), `checked_at`.  
  - Index : `(monitor_id, checked_at)` pour les graphiques et agrégations.

- **alerts / notifications** (à préciser en phase 2)  
  - Canaux : email, webhook, Slack, etc.  
  - Tables : `alert_channels`, `alert_rules`, `incidents` éventuels.

- **status_pages** (optionnel, phase ultérieure)  
  - `id`, `name`, `slug`, `user_id`, visibilité, liste de monitors associés.

### 4.2 Rétention des résultats

- **Config Laravel** (ex. `config('monitor.retention_months')`) : durée en mois avant suppression des lignes `monitor_checks`.  
- **Valeur par défaut** : 3 à 6 mois (à fixer dans la config).  
- Commande planifiée (ex. quotidienne) : suppression des `monitor_checks` où `checked_at` < now() - retention.  
- Évolution possible : paramètre par user ou global dans les settings.

### 4.3 À préciser plus tard

- Types de monitors V1 : HTTP(S) uniquement au démarrage, ou aussi keyword / ping / port dès la V1.

---

## 5. Phases de développement proposées

### Phase 1 – Fondations (MVP)

1. **Projet Laravel**  
   - Laravel 12, Redis configuré, queue Redis, `.env` et config.

2. **Modèle et migrations**  
   - `users` (standard), `monitors`, `monitor_checks`.  
   - Champs minimalistes mais prêts pour plusieurs types (ex. `type`, `target`).

3. **Contrat et implémentation Laravel**  
   - `MonitorCheckRunnerInterface`.  
   - `LaravelQueueCheckRunner` + `CheckMonitorJob` (Guzzle, timeout, un check par job).  
   - Enregistrement du binding dans un Service Provider selon `config('monitor.check_runner')`.

4. **Scheduler**  
   - Commande `monitors:dispatch-checks` : récupère les monitors à checker, stagger (délais), appelle `MonitorCheckRunnerInterface::dispatchBatch()`.  
   - Planification : `everyMinute()`.

5. **CRUD Monitors (backend)**  
   - Routes, controller, Form Requests, policy si besoin.  
   - Calcul de `next_check_at` à la création/édition.

6. **Interface minimale**  
   - Liste des monitors, statut (dernier check), bouton “Ajouter”.  
   - Pas encore de graphiques ni status page.

7. **Tests**  
   - Unit/feature : runner Laravel, job de check, commande dispatch, calcul `next_check_at`.  
   - Couverture ≥ 80 % sur les classes critiques.

### Phase 2 – Utilisable au quotidien

8. **Historique et indicateurs**  
   - Affichage des derniers résultats, uptime % sur 24h/7j/30j (requêtes sur `monitor_checks`).  
   - Optionnel : graphique simple (temps de réponse / statut dans le temps).

9. **Alertes**  
   - V1 : canal **email** uniquement.  
   - Règles : “alerter si down” (et éventuellement “alerter si up après incident”).  
   - Évolution : Slack, webhook, etc. en phase ultérieure.

10. **Amélioration charge**  
    - Vérifier le stagger (répartition sur 5 min), nombre de workers, timeouts.  
    - Nettoyage ou archivage des vieilles lignes `monitor_checks` (commande planifiée).

### Phase 3 – Bascule Go (optionnelle)

11. **Format de payload commun**  
    - Documenter le format Redis (ou API) : `monitor_id`, `url`/`target`, `type`, `timeout`, etc.  
    - S’assurer que `LaravelQueueCheckRunner` et le futur Go utilisent le même contrat.

12. **Implémentation Go**  
    - Service qui consomme la queue Redis (même queue ou dédiée “go”), exécute les checks en parallèle, écrit dans `monitor_checks` (connexion DB ou API Laravel “ingest results”).  
    - Déploiement : binaire + config (Redis, DB).

13. **GoServiceCheckRunner**  
    - Implémentation Laravel qui pousse les infos vers la queue consommée par Go (ou appelle l’API Go).  
    - Config `MONITOR_CHECK_RUNNER=go` + binding du contrat.

14. **Bascule et recette**  
    - Tester en “go”, comparer charge et latence.  
    - Documentation opérationnelle : lancer workers Laravel vs lancer le worker Go.

### Phase 4 – Évolutions (backlog)

- Status pages publiques.  
- Types de monitors : ping, port TCP, keyword dans la réponse.  
- Équipes / permissions.  
- API publique pour créer des monitors (tokens).  
- Intégrations (Slack, Discord, PagerDuty…).

---

## 6. Questions encore ouvertes (optionnel)

- **Types de monitors V1** : HTTP(S) uniquement au lancement, ou aussi “keyword dans la réponse” / ping / port dès la phase 1 ?  
- **Nom final** : seaMonitor retenu ou préférence pour UpWatch / Pingwall / CeyMonitor ?

---

## 7. Prochaines étapes immédiates

- Créer le projet Laravel (MariaDB, Redis, .env).  
- Auth maison : login, register, middleware.  
- Migrations : `monitors`, `monitor_checks` (+ config rétention).  
- Contrat + Laravel runner + job de check + commande scheduler.  
- CRUD monitors + vue liste minimale.  
- Commande de nettoyage des `monitor_checks` selon la rétention (config).

---

*Document créé le 2025-03-14. Décisions section 0 arrêtées le 2025-03-14.*
