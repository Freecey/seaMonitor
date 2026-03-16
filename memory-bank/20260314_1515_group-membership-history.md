# Historique d’appartenance aux groupes — 2026-03-14 15:15

- **Table `monitor_group_membership_history`** : `monitor_id`, `monitor_group_id` (nullable, nullOnDelete), `group_name` (snapshot si groupe supprimé), `joined_at`, `left_at` (null = encore dans le groupe).
- **Modèle `MonitorGroupMembershipHistory`** : relations `monitor`, `monitorGroup`, accesseur `display_group_name` (group_name ou nom du groupe ou « Groupe supprimé »).
- **Modèle `MonitorGroup`** : relation `membershipHistory()` (HasMany, ordre joined_at desc).
- **Modèle `Monitor`** : relation `groupMembershipHistory()` (HasMany).
- **Observer `MonitorObserver`** (enregistré dans `AppServiceProvider`) :
  - `created` : si le monitor est créé avec un groupe, insertion d’une ligne (joined_at = now(), left_at = null).
  - `updating` : si `monitor_group_id` change, fermeture de la période ouverte pour l’ancien groupe (left_at = now()) et ouverture d’une nouvelle pour le nouveau groupe.
- **Suppression de groupe** : dans `MonitorGroupController::destroy`, fermeture des périodes encore ouvertes pour ce groupe (car `monitors()->update()` ne déclenche pas l’observer), puis mise à jour des monitors et suppression du groupe.
- **Backfill** : migration `2026_03_16_100001` qui insère une entrée par monitor actuellement dans un groupe (joined_at = updated_at du monitor, left_at = null) pour ne pas perdre l’état actuel.
- **Affichage** : sur la page groupe (`monitor-groups/show`), section « Historique du groupe » listant les 100 dernières entrées (monitor, date d’entrée → date de sortie ou « toujours dans le groupe »).
