# Tasks done – 2026-03-14 (phase 1)

## Auth maison
- **AuthController** : showLoginForm, login, showRegisterForm, register, logout.
- **Routes** : login, register (guest), logout (auth), dashboard → redirect monitors.index.
- **Vues** : layouts/app, auth/login, auth/register (Tailwind, formulaires avec @csrf).

## Migrations
- **monitors** : user_id, name, type, target, interval_minutes, next_check_at, last_checked_at, status, timeout_seconds, expected_status_code, expected_keyword.
- **monitor_checks** : monitor_id, status, response_time_ms, status_code, error_message, checked_at.

## Modèles et logique métier
- **Monitor** : relations user(), checks(), scheduleNextCheck().
- **MonitorCheck** : relation monitor().
- **User** : relation monitors().

## Contrat et exécution des checks
- **MonitorCheckRunnerInterface** : dispatch(Monitor), dispatchBatch(iterable).
- **LaravelQueueCheckRunner** : dispatch vers CheckMonitorJob avec stagger (étalement sur 5 min).
- **GoServiceCheckRunner** : stub qui lève une exception (à implémenter plus tard).
- **CheckMonitorJob** : Guzzle GET sur target, création MonitorCheck, mise à jour Monitor (status, last_checked_at, next_check_at).
- **AppServiceProvider** : binding MonitorCheckRunnerInterface selon config('monitor.check_runner').

## Scheduler
- **DispatchMonitorChecksCommand** : monitors:dispatch-checks — récupère les monitors avec next_check_at <= now(), appelle le runner.
- **CleanupOldMonitorChecksCommand** : monitors:cleanup-checks — supprime les monitor_checks plus vieux que retention_months.
- **bootstrap/app.php** : schedule everyMinute pour dispatch-checks, daily pour cleanup-checks.

## CRUD Monitors
- **MonitorController** : index, create, store, show, edit, update, destroy (auth, policy).
- **StoreMonitorRequest** / **UpdateMonitorRequest** : validation (name, type, target, interval_minutes, etc.).
- **MonitorPolicy** : view, update, delete selon user_id.
- **Vues** : monitors/index, create, edit, show (liste, formulaire, détail avec historique des checks).
- **Routes** : resource monitors dans le groupe auth.
- **app.js** : toggle champ keyword quand type = keyword (pas de JS inline dans les vues).

## Divers
- **Controller** de base : trait AuthorizesRequests pour $this->authorize().
