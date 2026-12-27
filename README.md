# Sylius 2 — Mondial Relay

Choix du point relais au checkout et création des étiquettes dans l'admin.

> Premier développement, testé avec des réponses simulées écrites d'après la documentation de Mondial Relay.
> À valider avec un vrai compte (bac à sable pour les étiquettes) avant tout usage.

Installation : [docs/INSTALLATION.md](docs/INSTALLATION.md).

Ce que fait le plugin :

- réglages dans l'admin (Configuration > Mondial Relay) : codes d'accès stockés chiffrés, expéditeur, modes de livraison concernés ;
- à l'étape livraison, recherche par code postal et choix du point ; l'adresse enregistrée est redemandée à Mondial Relay ;
- commande impossible sans point relais dans le pays de livraison ;
- sur la commande dans l'admin : point choisi, création de l'étiquette (une seule), numéro repris comme numéro de suivi.

Non couvert : carte géographique, suivi du colis, retours, livraison à domicile, plusieurs colis, API « headless » de choix du point.

Développement : `composer install`, puis `vendor/bin/ecs check`, `vendor/bin/phpstan analyse` et `vendor/bin/phpunit`.
