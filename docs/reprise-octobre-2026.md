# Reprise des inscriptions vers Octobre 2026

Migration facultative, preparee et non executee automatiquement.

Periode : date d'inscription du **1 juillet 2026 a la date d'execution sur le serveur incluse**. Aucun identifiant, effectif ou resultat de la base locale n'est utilise. Tous les campus sont concernes. Pour figer la date, definir la variable d'environnement CEF_OCTOBER2026_CUTOFF au format AAAA-MM-JJ avant la previsualisation et l'execution.

Depuis le dossier `app`, avec le PHP du projet :

```powershell
php scripts/preview_october_2026.php
php artisan migrate --path=database/migrations/optional_october_2026 --force
```

Executer d'abord la migration de structure `database/migrations/flexible_sessions` sur une nouvelle installation. Effectuer une sauvegarde de la base avant la reprise.

La reprise cree ou reutilise **Octobre 2026**, annee academique **2026-2027**. Elle remplace aussi les sessions deja affectees aux inscriptions de la periode et a leurs paiements explicitement lies. Les anciennes affectations sont sauvegardees dans `cef_october_2026_assignment_backup`. Aucun montant ni note n'est modifie.

Les dossiers appartenant a une autre annee academique sont exclus et restent a verifier individuellement. Leurs annees et leurs donnees restent inchangees. Les effectifs reels sont calcules par le script de previsualisation sur la base du serveur.

Les paiements sans lien d'inscription et les notes ne sont rattaches que si l'etudiant n'a qu'une seule inscription dans l'annee, dans le meme campus et, pour les notes, dans la meme specialite. Les donnees ambigues restent disponibles dans Toutes les sessions / historique et demandent un controle individuel.

La reprise est transactionnelle et idempotente. Le `down()` restaure les anciennes affectations sauvegardees, sauf celles modifiees entre-temps vers une autre session. Utiliser le rollback Artisan seulement si cette reprise est le dernier lot de migrations ; sinon faire executer son `down()` de facon ciblee par l'administrateur technique.

Les recus affichent la **situation actuelle** de l'inscription : cumul des versements de la meme categorie, bourse pour la scolarite, reste du et avance eventuelle. Reimprimer un ancien recu affiche donc le solde actuel. Une bourse reste annuelle. Si plusieurs inscriptions existent dans la meme annee, elle n'est pas deduite automatiquement : le recu indique que sa repartition doit etre verifiee par l'administration.
