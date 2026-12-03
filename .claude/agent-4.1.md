# Règles propres à Pastell 4.1

Branche de maintenance `4.1.x` : version courante `4.1`, PHP 8.1.

## Commandes

Tout passe par le `Makefile`, qui démarre les conteneurs Docker si besoin. Ne pas lancer `phpunit`, `phpcs` ou `phpstan` directement sur l'hôte.

- `make phpcs` : style de code. `make phpcbf` corrige automatiquement.
- `make phpstan` : analyse statique.
- `make phpunit` : tests unitaires.
- Un seul test : `docker compose -f docker/docker-compose.yml -f docker/docker-compose.dev.yml exec web vendor/bin/phpunit --filter <nomDuTest> <fichier>` (ajouter `-f docker/docker-compose.override.yml` s'il existe).

Avant de considérer une tâche terminée, lancer `make phpstan`, `make phpcs` et `make phpunit`, et corriger les erreurs introduites.

## Version de patch

- Ne pas modifier la signature (paramètres, types, retour) des méthodes publiques existantes : ajouter une nouvelle méthode et déprécier l'ancienne.
- Pas de syntaxe postérieure à PHP 8.1 (classes `readonly`, types DNF, constantes typées…).
