# Phase 4 – tâches réalisées (2025-03-14)

- **Status pages** : migration exécutée ; vues Blade créées (index, create, edit, show, public) ; ordre des monitors via pivot `sort_order` ; lien « Status pages » et « Voir la page publique » dans la nav / liste.
- **Types monitor** : migration `port` sur `monitors` ; types `ping` et `port` dans les Form Requests et le job ; `CheckMonitorJob` : branche `checkPing` (Process::run ping) et `checkPort` (fsockopen) ; formulaires create/edit avec champs conditionnels (URL / Hôte + Port) et JS pour afficher/masquer les champs.
- **API** : Laravel Sanctum installé ; `HasApiTokens` sur `User` ; table `personal_access_tokens` ; routes `api.php` avec `apiResource` nommées `api.monitors` ; `Api\MonitorController` (index, store, show, update, destroy en JSON) ; page « API » (Tokens) : liste, création, révocation ; lien « API » dans la nav.
- **Intégrations** : colonnes `webhook_url` et `webhook_type` sur `monitors` ; dans `CheckMonitorJob`, envoi POST au webhook en cas d’événement down/recovery ; formats générique (JSON), Slack (attachments), Discord (embeds) ; champs webhook dans create/edit monitor.
- Tous les tests (26) passent.
