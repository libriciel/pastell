# Règles d'équipe Pastell

Règles partagées par l'équipe Pastell, communes à toutes les versions. Les règles propres à chaque version sont dans `.claude/agent-<version>.md` ; le hook charge celui de la version en tête du CHANGELOG.

Ces règles s'appliquent au nouveau code et aux lignes existantes que la tâche oblige à modifier : par exemple, en refactorant un service, les anciennes lignes touchées sont mises en conformité au passage, autant que possible. Le code hors du périmètre de la tâche n'est pas retouché.

## Git

- Ne pas gérer le workflow git : pas de branche, de commit, de rebase, de merge ni de push. Le développeur s'en charge.

## Architecture

- La logique métier va dans des services dédiés (ex. `PasswordResetService`, `UserUpdateService`). Pas de logique dans les contrôleurs, les vues ni les modèles.
- Dans les nouveaux services, les dépendances sont injectées par le constructeur : ni instanciation directe, ni accès global.
- Ne pas utiliser de classe ni de méthode dépréciée (`@deprecated`) : utiliser le remplaçant indiqué.

## Sécurité

- Dans les vues, échapper toute sortie avec `hecho()`.
- Vérifier le jeton CSRF dans toute action POST.

## Contrôleurs

Ordre des étapes dans une action :

1. Récupération des valeurs GET/POST.
2. Vérification des droits.
3. Vérification des valeurs (présence, format) et redirections. La validation métier reste dans le service.
4. Appel des actions/services ; les exceptions métier sont converties en `setLastError` suivi d'une redirection.
5. Assignation des paramètres de vue.
6. Assignation de `menuGaucheSelect`, de la navigation, du titre de page et du template, puis `renderDefault`.

Une action de traitement (POST) s'arrête après l'étape 4 : message (`setLastMessage` / `setLastError`) puis redirection.

## Dépréciations

- Ne jamais supprimer le code déprécié : le marquer `@deprecated <version> Use <Remplaçant> instead`, avec la version courante et la classe ou méthode à utiliser à la place.
- Ajouter la ligne correspondante dans la catégorie `### Dépréciations` du CHANGELOG.

## Nommage

- Noms (classes, méthodes, variables, constantes) et commentaires en anglais, orthographe britannique (`initialise`, `colour`, `behaviour`). Garder les termes métier existants en français (`entite`, `flux`…).
- Textes affichés à l'utilisateur (messages, libellés) en français.
- Variable contenant un objet : camelCase, nommée d'après sa classe. Une instance de `DocumentEmail` s'appelle `$documentEmail`, pas `$email`.
- Variable contenant des données (tableau, chaîne, nombre…) : snake_case (`$user_info`, `$document_title`).
- Proscrire les noms génériques comme `$info` : toujours donner le contexte (`$user_info`, `$job_info`…).

## Typage

- Typer les paramètres et le retour de chaque fonction dès que c'est possible.
- `declare(strict_types=1);` dans chaque nouveau fichier.

## Commentaires et docblocks

- Pas de commentaire superflu : uniquement ce qui est strictement nécessaire à la compréhension, de façon concise. Paraphraser le code est interdit.
- Docblocks : les `@throws`, déclarés de façon exhaustive (toutes les exceptions pouvant remonter, y compris celles des méthodes appelées et non interceptées). `@param`, `@return` et `@var` seulement quand le type natif ne suffit pas (forme d'un tableau, générique), sans phrase descriptive.

## Style PHP

- Préférer les simples quotes `'…'` aux doubles quotes quand on a le choix.
- Nouvelles classes `final` par défaut, propriétés `readonly` quand c'est possible, promotion des paramètres du constructeur.
- Enums ou constantes plutôt que des chaînes et nombres en dur.
- Requêtes SQL écrites en heredoc `<<<SQL`, avec des paramètres liés : jamais de concaténation de valeurs.
- Ne pas retourner de tableau à déstructurer (`[$sql, $values] = $this->buildListQuery(...)`) : préférer plusieurs méthodes ou un objet dédié.

## Tests

- Tout nouveau service ou correctif a un test ; un correctif de bug a un test qui échouait avant lui.
- Noms de méthodes de test le plus courts possible : 5 mots maximum (camelCase découpé, `test` compte comme un mot). Ne dépasser que si c'est vraiment nécessaire.
- Assertions en appel statique : `self::assertSame(...)`, jamais `$this->assertSame(...)`.
- Adresses e-mail de test : placeholders sur le domaine réservé `.invalid` (ex. `johndoe@example.invalid`).

## CHANGELOG

- Une version sort le premier lundi de chaque mois et couvre un mois de travail. Format : `## [5.0.10] - 2026-10-05`.
- Si la date du bloc le plus récent est dépassée, ouvrir un nouveau bloc : version de patch suivante, datée du premier lundi du mois suivant.
- Toute issue qui impacte les utilisateurs ou les développeurs externes ajoute une ligne concise, en français, terminée par le numéro du ticket (`#2602`).
- Catégories, dans cet ordre : `### Ajouts`, `### Évolutions`, `### Corrections`, `### Suppressions`, `### Suppressions d'éléments dépréciés`, `### Dépréciations`, `### Sécurité`.
