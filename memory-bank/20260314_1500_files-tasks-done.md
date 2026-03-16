# Tâches effectuées — 2026-03-14 15:00

- **Status pages : groupes vs sites distincts**
  - Migration `status_page_group` (pivot `status_page_id`, `monitor_group_id`, `sort_order`) pour lier les status pages aux groupes.
  - Modèle `StatusPage` : relation `groups()` (belongsToMany `MonitorGroup`).
  - Modèle `MonitorGroup` : relation `statusPages()` (belongsToMany) + import `BelongsToMany`.
  - `StatusPageController` : suppression de `resolveMonitorIdsFromRequest` (plus de fusion groupes + monitors). Ajout de `syncGroups()` ; sauvegarde séparée des `group_ids` et `monitor_ids` (un site peut apparaître 2× : dans un groupe et en individuel).
  - `StatusPageController` : `show` charge `groups.monitors` et `monitors` ; `edit` charge `groups` pour pré-cocher les cases.
  - `PublicStatusPageController` : chargement `groups.monitors` et `monitors` pour la page publique.
  - Vues `status-pages/show.blade.php` et `status-pages/public.blade.php` : section 1 = blocs par groupe (nom du groupe + tous ses monitors), section 2 = « Sites ajoutés individuellement » (`$statusPage->monitors`).
  - Vue `status-pages/edit.blade.php` : pré-sélection des groupes via `$statusPage->groups->pluck('id')` (plus de déduction à partir des monitors).
  - Index status pages : `withCount(['monitors','groups'])` et libellé « X groupe(s), Y site(s) individuel(s) ».
- Tests PHPUnit : 32 passent.
