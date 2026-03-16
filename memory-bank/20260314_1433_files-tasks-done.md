# Tasks done – 2026-03-14

- Projet Laravel 12 créé dans le workspace (ceyMonitor), déplacé à la racine.
- Nom d’application : **seaMonitor**.
- Base de données : **MariaDB** `seaMonitor` (127.0.0.1, root, azerty123) configurée dans `.env`.
- Queue : **Redis** configuré (`QUEUE_CONNECTION=redis`).
- Migrations Laravel exécutées sur MariaDB (users, cache, jobs).
- Fichier **config/monitor.php** ajouté : `check_runner` (laravel|go), `retention_months` (défaut 6).
- Variables d’environnement **MONITOR_CHECK_RUNNER** et **MONITOR_RETENTION_MONTHS** ajoutées dans `.env` et `.env.example`.
- `.env.example` aligné : APP_NAME=seaMonitor, DB mysql, QUEUE redis.
