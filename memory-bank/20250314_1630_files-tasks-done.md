# Tasks done — 2025-03-14

- **Retries & retry interval** : colonnes `retries` (0–10), `retry_interval_seconds` (10–600), `consecutive_failures` ; logique dans `CheckMonitorJob` : en cas d’échec, si `retries > 0` et `consecutive_failures <= retries`, planification d’un nouveau check dans `retry_interval_seconds` sans marquer down ni notifier ; sinon marquage down + notification. Réussite → `consecutive_failures = 0`.
- **Advanced — certificat SSL** : `notify_cert_expiry` (bool), `cert_expiry_days` (1–90) ; après un check HTTP(S) réussi, si activé, récupération du certificat via `stream_socket_client` + `openssl_x509_parse` et notification `MonitorCertExpiryNotification` si expiration dans les X jours.
- **Advanced — ignorer erreurs TLS** : `ignore_ssl_errors` (bool) ; dans `checkHttp()`, option Guzzle `verify => !ignore_ssl_errors` pour ne pas faire échouer le check sur erreur de certificat.
- **Migration** : `2026_03_15_400000_add_retries_and_advanced_to_monitors_table.php`.
- **Modèle Monitor** : fillable/casts/attributes pour les nouveaux champs ; `scheduleNextCheck(bool $afterFailure = false)` pour planifier soit en retry (secondes) soit en intervalle (minutes).
- **Form requests** : validation `retries`, `retry_interval_seconds`, `notify_cert_expiry`, `cert_expiry_days`, `ignore_ssl_errors` dans Store et Update.
- **Controllers** : web + API passent les nouveaux champs en create/update.
- **Vues create/edit** : champs Retries, Intervalle entre retries ; section « Avancé » avec alerte expiration certificat (checkbox + jours), ignorer erreurs TLS (checkbox). JS dans `app.js` pour afficher/masquer le champ « jours » selon la checkbox certificat.
- **Notification** : `MonitorCertExpiryNotification` (mail) pour expiration SSL.
- **Tests** : `CheckMonitorJobTest` — retry avant down, down après épuisement des retries, reset `consecutive_failures` au recovery.
