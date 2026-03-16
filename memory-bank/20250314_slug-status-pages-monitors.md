# Slugs courts — Status pages & Monitors

## Fait

- **Status pages**  
  - `StatusPage::getRouteKeyName()` → `slug`. Les routes resource utilisent le slug dans l’URL (`/status-pages/{slug}`).  
  - Nouveau : génération d’un **slug court** (8 caractères alphanumériques) via `StatusPage::generateShortSlug()` si le champ slug est vide à la création.  
  - Création : `generateShortSlug()` par défaut ; mise à jour : slug conservé si non fourni.  
  - L’URL publique reste `/status/{slug}` (inchangée).

- **Monitors**  
  - Migration `2026_03_16_400000_add_slug_to_monitors_table` : colonne `slug` (unique, 24 caractères), backfill aléatoire pour les enregistrements existants.  
  - `Monitor::getRouteKeyName()` → `slug`. Routes resource : `/monitors/{slug}`.  
  - Génération automatique du slug à la création dans `Monitor::booted()` (creating) via `Monitor::generateShortSlug()` (8 caractères).

- **Vue**  
  - Libellé formulaire status page (create) : « Slug (optionnel, slug court généré si vide) ».

- **Tests**  
  - Tous les tests passent ; les factories créent des monitors avec slug auto-généré.
