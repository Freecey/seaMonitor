# Historique uptime des groupes — 2026-03-14 15:25

- **Table `monitor_group_snapshots`** : `monitor_group_id`, `recorded_at`, `status` (up/degraded/down), `up_count`, `down_count`, `unknown_count`. Un snapshot par groupe (ayant au moins un monitor) enregistré chaque minute.
- **Modèle `MonitorGroupSnapshot`** : relation `monitorGroup`, cast `recorded_at` en datetime.
- **Modèle `MonitorGroup`** : relation `snapshots()`, `getStatusCounts()` (up/down/unknown), `getUptimeStats()` (24h / 7d / 30d = part des snapshots où status = 'up', même logique que Monitor).
- **Commande `monitors:record-group-snapshots`** : parcourt les groupes qui ont des monitors, enregistre un snapshot (statut + comptes). Planifiée **chaque minute** dans `bootstrap/app.php`.
- **Nettoyage** : dans `monitors:cleanup-checks`, suppression des snapshots plus vieux que `config('monitor.retention_months', 6)`.
- **Page groupe (show)** : bloc « Uptime du groupe » (24h, 7j, 30d), graphique « Historique uptime du groupe » (24h / 7j) avec courbe statut (up = vert, dégradé = orange, down = rouge). Données passées par le contrôleur (`chartData24h`, `chartData7d`).
- **JS `app.js`** : initialisation du graphique groupe si `#group-uptime-chart` et données JSON présents (boutons 24h / 7j, tooltip avec up/down counts).
