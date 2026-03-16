# Phase 2 – Uptime + alertes (2026-03-14)

## Indicateurs d’uptime
- **Monitor::uptimePercentForHours(int)** : part de checks « up » sur la période (une requête par période).
- **Monitor::getUptimeStats()** : retourne `['24h' => ?float, '7d' => ?float, '30d' => ?float]` en une seule requête SQL (aggregation sur `monitor_checks`).
- **Liste (index)** : affichage 24h / 7j / 30j en % à côté de chaque monitor quand des checks existent.
- **Détail (show)** : bloc récap 24h, 7j, 30j au-dessus de la liste des derniers checks.

## Alertes email
- **Migration** : colonnes `notify_on_down` et `notify_on_recovery` sur `monitors` (boolean, défaut true).
- **MonitorDownNotification** : mail « Monitor down » avec nom, URL, message d’erreur optionnel, lien vers le monitor (ShouldQueue).
- **MonitorRecoveredNotification** : mail « Monitor de nouveau en ligne » (ShouldQueue).
- **CheckMonitorJob** : après mise à jour du statut, si `notify_on_down` et status = down → envoi MonitorDownNotification ; si `notify_on_recovery` et ancien statut = down et nouveau = up → envoi MonitorRecoveredNotification. Envoi à `$monitor->user`.
- **Formulaires** : cases à cocher « Alerter quand down » et « Alerter quand de nouveau en ligne » sur create et edit (StoreMonitorRequest / UpdateMonitorRequest + contrôleur).

## Fichiers modifiés / ajoutés
- `database/migrations/2026_03_14_100000_add_alert_preferences_to_monitors_table.php`
- `app/Models/Monitor.php` (fillable, casts, getUptimeStats, uptimePercentForHours)
- `app/Notifications/MonitorDownNotification.php`, `MonitorRecoveredNotification.php`
- `app/Jobs/CheckMonitorJob.php` (notifications après update)
- `app/Http/Controllers/MonitorController.php` (uptimeStats sur index/show, create/update avec notify_*)
- `app/Http/Requests/StoreMonitorRequest.php`, `UpdateMonitorRequest.php` (règles notify_on_down, notify_on_recovery)
- `resources/views/monitors/index.blade.php`, `show.blade.php`, `create.blade.php`, `edit.blade.php`
