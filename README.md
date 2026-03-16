# seaMonitor

Application d’uptime monitoring (type UptimeRobot / Pulsetic / Uptime Kuma) : surveillance d’URLs et serveurs, alertes email, indicateurs d’uptime. Laravel 12 + Blade + Vanilla JS + Redis.

**Fonctionnalités** : monitors HTTP/keyword/ping/port, uptime 24h–7j–30j, graphique temps de réponse (24 h) sur la page détail, alertes email down/recovery, webhooks (générique, Slack, Discord), status pages publiques, API REST (Sanctum) + tokens.

## Prérequis

- PHP 8.2+
- Composer
- MariaDB / MySQL
- Redis
- Node.js / npm (pour les assets)

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configurer `.env` :

- `DB_*` : base MariaDB/MySQL
- `REDIS_HOST`, `REDIS_PORT` : Redis
- `QUEUE_CONNECTION=redis`
- `MONITOR_CHECK_RUNNER=laravel` (ou `go` quand le worker Go est en place)
- `MONITOR_RETENTION_MONTHS=6` (rétention des résultats en mois)

```bash
php artisan migrate
npm install && npm run build
```

## Lancer l’application

- **Web** : `php artisan serve` (ou configurer le vhost / ISPConfig)
- **Queue** (obligatoire pour les checks) :  
  `php artisan queue:work redis`  
  À lancer en arrière-plan (systemd, Supervisor, etc.) en production.
- **Scheduler** (pour planifier les checks) :  
  `php artisan schedule:work`  
  Ou une entrée cron : `* * * * * cd /chemin/vers/ceyMonitor && php artisan schedule:run >> /dev/null 2>&1`

Sans worker queue, les jobs de check ne s’exécutent pas. Sans scheduler, les checks ne sont pas déclenchés chaque minute.

## Commandes utiles

- `php artisan monitors:dispatch-checks` : enqueue les monitors à checker (appelé par le scheduler).
- `php artisan monitors:cleanup-checks` : supprime les anciens résultats selon `MONITOR_RETENTION_MONTHS` (planifié en daily).

## Tests

```bash
php artisan test
```

Tests Feature (auth, CRUD monitors, policy) et Unit (Monitor, CheckMonitorJob, DispatchMonitorChecksCommand). Base SQLite en mémoire pour les tests.

## Documentation

- [Plan de développement et architecture](docs/PLAN-DEV-UPTIME.md)

## Licence

MIT.
