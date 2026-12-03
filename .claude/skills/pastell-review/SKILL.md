---
name: pastell-review
description: Format imposé pour restituer une revue de code Pastell (merge request, diff, branche, fichier), y compris les résultats de /code-review et /security-review. À utiliser dès qu'on présente des remarques de revue.
---

# Format des revues de code

Restituer la revue en français, avec la structure ci-dessous.

## Contenu

- Ne remonter que des points vérifiés dans le code : relire le code cité avant de l'inclure. Un point non confirmé est écarté ou passe en note, marqué « à vérifier ».
- Se limiter au périmètre de la modification. Un problème déjà présent avant elle va dans la section « Hors périmètre », pas dans le classement par gravité.
- Pas de doublon : un même défaut présent à plusieurs endroits fait un seul point, qui liste tous les emplacements.

## Gravité

- **Majeur** : bloque la fusion. Faille, perte ou corruption de données, régression, plantage, rupture de compatibilité.
- **Mineur** : à corriger avant fusion, sans risque immédiat. Règle d'équipe enfreinte, test manquant, cas limite mal géré.
- **Notes** : suggestion facultative, question, amélioration de lisibilité.

## Types

`Sécurité`, `Bug`, `Changement de comportement`, `Compatibilité` (signature publique, API, schéma de base, version de patch), `Performance`, `Architecture`, `Règles d'équipe`, `Propreté de code`, `Tests`, `Documentation` (CHANGELOG, dépréciations, messages).

## Structure

```markdown
## Revue : <cible>

**Verdict** : à corriger | fusionnable après corrections mineures | fusionnable
**Bilan** : 2 majeurs · 3 mineurs · 1 note

### Majeur

**1. [Sécurité] Titre court**
`chemin/fichier.php:42`
Problème : ce qui ne va pas, en une ou deux phrases.
Scénario : entrée ou état concret → résultat incorrect.
Correction : ce qu'il faut faire.

**2. [Bug] …**

### Mineur

**3. [Tests] …**

### Notes

**6. [Propreté de code] …**

### Hors périmètre

**7. [Bug] …**
```

- Numérotation continue sur tout le rapport : elle ne repart pas à 1 d'une section à l'autre, pour qu'on puisse citer « point 4 » sans ambiguïté.
- Dans chaque section, trier par type puis par importance.
- « Scénario » est obligatoire pour les majeurs, facultatif ailleurs. Les notes peuvent tenir en une seule ligne.
- Omettre les sections vides. Sans aucun point : écrire « Aucune remarque » avec le verdict.
- Pas de bloc de code, sauf un extrait de quelques lignes quand la correction n'est pas évidente.
