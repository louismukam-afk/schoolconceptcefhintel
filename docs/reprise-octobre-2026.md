# Reprise des inscriptions vers Octobre 2026

Migration facultative, preparee et non executee automatiquement.

Periode : date d'inscription du **1 juillet 2026 au 15 novembre 2026 inclus**. La borne reste fixe lors d'une execution ulterieure. Tous les campus sont concernes, independamment des filtres de navigation.

Depuis le dossier `app`, avec le PHP du projet :

```powershell
php scripts/preview_october_2026.php
php artisan migrate --path=database/migrations/optional_october_2026 --force
```

Executer d'abord la migration de structure `database/migrations/flexible_sessions` sur une nouvelle installation. Effectuer une sauvegarde de la base avant la reprise.

La reprise cree ou reutilise **Octobre 2026**, annee academique **2026-2027**. Elle remplace aussi les sessions deja affectees aux inscriptions de la periode et a leurs paiements explicitement lies. Les anciennes affectations sont sauvegardees dans `cef_october_2026_assignment_backup`. Aucun montant ni note n'est modifie.

Les dossiers appartenant a une autre annee academique sont exclus et restent a verifier individuellement. Leurs annees et leurs donnees restent inchangees. Verification du 15 novembre 2026 : 1 172 dossiers dans la periode, dont 319 eligibles en 2026-2027 et 853 exclus pour verification.

Les paiements sans lien d'inscription et les notes ne sont rattaches que si l'etudiant n'a qu'une seule inscription dans l'annee, dans le meme campus et, pour les notes, dans la meme specialite. Les donnees ambigues restent disponibles dans Toutes les sessions / historique et demandent un controle individuel.

La reprise est transactionnelle et idempotente. Le `down()` restaure les anciennes affectations sauvegardees, sauf celles modifiees entre-temps vers une autre session. Utiliser le rollback Artisan seulement si cette reprise est le dernier lot de migrations ; sinon faire executer son `down()` de facon ciblee par l'administrateur technique.

Les recus affichent la **situation actuelle** de l'inscription : cumul des versements de la meme categorie, bourse pour la scolarite, reste du et avance eventuelle. Reimprimer un ancien recu affiche donc le solde actuel. Une bourse reste annuelle. Si plusieurs inscriptions existent dans la meme annee, elle n'est pas deduite automatiquement : le recu indique que sa repartition doit etre verifiee par l'administration.
