# Installation

## 1. Paquet

```bash
composer config repositories.golden-market-mondialrelay '{"type":"vcs","url":"https://github.com/golden-market/sylius2-mondialrelay.git","no-api":true}'
composer require golden-market/sylius2-mondialrelay:dev-main
```

## 2. Bundle et routes

`config/bundles.php` :

```php
GoldenMarket\SyliusMondialRelayPlugin\GoldenMarketSyliusMondialRelayPlugin::class => ['all' => true],
```

`config/routes/golden_market_mondialrelay.yaml` (reprendre le préfixe d'admin et de boutique du projet) :

```yaml
golden_market_mondial_relay_shop:
    resource: '@GoldenMarketSyliusMondialRelayPlugin/config/routes/shop.yaml'
    prefix: /{_locale}
    requirements:
        _locale: ^[A-Za-z]{2,4}(_([A-Za-z]{4}|[0-9]{3}))?(_([A-Za-z]{2}|[0-9]{3}))?$

golden_market_mondial_relay_admin:
    resource: '@GoldenMarketSyliusMondialRelayPlugin/config/routes/admin.yaml'
    prefix: '/%sylius_admin.path_name%'
```

## 3. Base et clé de chiffrement

```bash
php bin/console doctrine:migrations:migrate
```

Les codes d'accès sont chiffrés avec la clé de paiement de Sylius : la générer sur le serveur
(`php bin/console sylius:payment:generate-key`) **avant** de les saisir. Changer de clé oblige à les ressaisir.

## 4. Réglages

1. Créer le mode de livraison (nom, zone, tarif) dans l'admin, **désactivé** tant que les réglages ne sont pas faits.
2. Configuration > Mondial Relay : cocher ce mode, saisir le code enseigne et la clé privée (recherche),
   l'identifiant et le mot de passe API (étiquettes, plateforme de test d'abord), et l'expéditeur.
3. Choisir la remise des colis selon le contrat (enlèvement chez le marchand ou dépôt en point relais), puis activer le mode.
4. Vérifier « grammes pour 1 unité de poids » : il sert à préremplir le poids de l'étiquette.

La recherche de points relais n'a pas de plateforme de test dans ce plugin : elle utilise le compte saisi.

## Point relais dans les e-mails

Les e-mails de commande et d'expédition de Sylius appartiennent à la boutique : les surcharger pour y
ajouter le point. `templates/bundles/SyliusCoreBundle/Email/orderConfirmation.html.twig` :

```twig
{% extends '@!SyliusCore/Email/orderConfirmation.html.twig' %}

{% block content %}
    {{ parent() }}
    {{ include('@GoldenMarketSyliusMondialRelayPlugin/email/pickup_point.html.twig') }}
{% endblock %}
```

Même chose pour `shipmentConfirmation.html.twig`.

## Sources

- Recherche : « Web Service Solution » V5.14, <https://storage.mondialrelay.fr/web-service-solution-v514-EN.pdf>
  et <https://api.mondialrelay.com/Web_Services.asmx?WSDL>.
- Étiquettes : « Web service Dual Carrier » V2.7.1, <https://storage.mondialrelay.fr/web-service-dual-carrier-v-271.pdf>.
