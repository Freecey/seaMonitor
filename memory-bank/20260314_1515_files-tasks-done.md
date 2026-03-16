# Tâches effectuées — 2026-03-14 15:15

- Historique d’appartenance aux groupes : table `monitor_group_membership_history` (joined_at / left_at, group_name snapshot).
- Modèle `MonitorGroupMembershipHistory`, relations sur `Monitor` et `MonitorGroup`.
- Observer `MonitorObserver` : enregistrement automatique à l’ajout/retrait d’un site d’un groupe.
- Fermeture des périodes à la suppression d’un groupe (dans le contrôleur).
- Migration de backfill pour les monitors déjà dans un groupe.
- Section « Historique du groupe » sur la page détail d’un groupe (show).
