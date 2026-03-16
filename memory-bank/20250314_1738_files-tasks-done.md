# Tasks done — 2025-03-14

- **Favicon** : ajout de `<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">` dans le `<head>` de `resources/views/layouts/app.blade.php` et de `resources/views/welcome.blade.php`.
- **Logo dans la nav** : dans `resources/views/layouts/app.blade.php`, remplacement du lien texte `{{ config('app.name') }}` par une image `<img src="{{ asset('seamonitor-logo.png') }}" alt="..." class="h-8 w-auto">` dans le lien vers le dashboard.
- **Logo sur la page d'accueil** : dans `resources/views/welcome.blade.php`, remplacement du titre texte dans le header par la même image logo (lien vers `/`).
