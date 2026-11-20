# Gestion des sessions de formation

Le bouton **Modifier l'année académique** reste accessible en haut de l'accueil. Il ouvre le formulaire permettant de passer à une autre année ou de saisir directement une nouvelle année consécutive, à partir de 2017-2018.

1. Choisir l'année académique.
2. Dans **Gérer les sessions**, créer le nom et le type souhaités, ainsi que le mois et l'année de la session. Plusieurs sessions peuvent partager le même mois. Aucun couple Avril/Octobre n'est créé automatiquement.
3. Le formulaire d'inscription propose les sessions de cette année. Par exemple, choisir 2025-2026 pour inscrire dans Octobre 2025, ou 2026-2027 pour Octobre 2026.
4. Le formulaire de modification affiche la session enregistrée. Un changement rattache les paiements explicitement liés à l'inscription à la nouvelle session, sans modifier les montants. Les notes et paiements sans lien explicite ne suivent automatiquement que si l'inscription est unique pour l'étudiant dans l'année ; les autres données demandent une vérification individuelle.

Le choix du formulaire est prioritaire sur le filtre de navigation. Le filtre de navigation reste inchangé après l'enregistrement : choisir ensuite la session concernée pour consulter le dossier.

Quand une session est sélectionnée en haut de page, les effectifs, les notes, la génération des relevés, les nouvelles archives de relevés et PV et les états financiers sont filtrés par cette session. Les nouvelles opérations financières sans inscription, comme les dépenses et transferts, reçoivent la session active. Les soldes actuels des caisses et banques restent les soldes réels globaux des comptes ; les mouvements et totaux de période affichés sont ceux de la session.

**Toutes les sessions / historique** conserve l'accès aux données anciennes sans session. Les archives existantes ne reçoivent pas une session supposée. Les reçus affichent la situation actuelle, avec un cumul distinct par catégorie de frais, le reste à payer et le trop-perçu éventuel.

## Installation sur le serveur

Déployer le code, puis exécuter les migrations de structure manquantes depuis `app`, avec le PHP configuré pour le projet :

```sh
php artisan migrate --path=database/migrations/formation_sessions --force
php artisan migrate --path=database/migrations/flexible_sessions --force
php artisan migrate --path=database/migrations/session_archives --force
php artisan view:clear
```

Ces migrations ajoutent la structure et conservent les données existantes. Elles ne lancent pas la reprise des inscriptions historiques.

La reprise facultative de juillet 2026 vers Octobre 2026 est décrite dans [reprise-octobre-2026.md](reprise-octobre-2026.md). Son aperçu doit être exécuté **sur le serveur** : aucun effectif ni identifiant de la base locale n'est intégré à la migration. Les années des dossiers hors 2026-2027 restent inchangées, conformément au choix retenu.
