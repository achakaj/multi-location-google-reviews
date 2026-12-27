# Multi-location Google Reviews

*Rédigé pour Adrien.*

Un plugin WordPress que j'ai développé pour un client qui a plusieurs restaurants.

Il existe beaucoup de plugins d'avis Google, mais la plupart ne gèrent qu'une seule fiche. Ici, chaque établissement a sa page sur le site et affiche les avis de sa propre fiche Google. Pour en ajouter un nouveau, il suffit de créer sa page : le plugin retrouve sa fiche Google tout seul.

Les avis sont mis à jour chaque jour. Le client peut aussi en ajouter à la main, et si Google ne répond pas, ce sont ceux-là qui s'affichent. La section n'est donc jamais vide.

J'ai retiré les données du client. Le code est dans `src/`, un fichier par rôle.

## Les fichiers

- `google-places-reviews.php` : le fichier principal du plugin, il charge tout le reste.
- `src/Plugin.php` : relie les différentes parties entre elles au démarrage.
- `src/Settings.php` : la page de réglages dans l'admin (clé Google, note minimale, nombre d'avis affichés).
- `src/PlacesClient.php` : c'est lui qui parle à Google pour récupérer les avis.
- `src/ReviewSync.php` : retrouve la fiche Google de chaque établissement et enregistre ses avis.
- `src/ReviewMerger.php` : mélange les avis Google et les avis ajoutés à la main, enlève les doublons et garde les meilleurs.
- `src/Scheduler.php` : lance la mise à jour automatique une fois par jour.
- `src/Stars.php` : transforme une note en étoiles (★★★★☆).
- `src/Cli/SyncCommand.php` : permet de lancer la mise à jour à la main depuis le serveur.
- `src/Shortcode/ReviewSummary.php` : affiche la note moyenne et le lien vers la fiche Google sur la page.

Ce code est partagé seulement pour être lu. Il ne peut pas être utilisé, copié ou modifié sans mon accord.

Abdel Achakaj
