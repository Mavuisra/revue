# Congo-Afrique

Site web et espace membre de la revue **Congo-Afrique** (PHP, MySQL).

## Prérequis

- PHP 8.x
- MySQL / MariaDB
- Composer
- Apache (mod_rewrite) ou équivalent

## Installation

```bash
composer install
cp .env.example .env
cp config/google_config.example.php config/google_config.local.php
cp config/smtp.local.php.example config/smtp.local.php   # si présent
```

Renseignez `.env`, `config/google_config.local.php` et `config/smtp.local.php` avec vos identifiants.

## Dépôt

- Ne jamais committer `.env`, `config/google_config.local.php`, `config/smtp.local.php`
- Le dossier `vendor/` s’installe via Composer
- Les uploads utilisateur (`uploads/`, `private/`) ne sont pas versionnés

## Production

- URL : https://congoafrique.cd
- URI OAuth Google : `https://congoafrique.cd/membre/google-callback`
