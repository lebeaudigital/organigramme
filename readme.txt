=== Organigramme ===
Contributors: lebeaudigital
Tags: organigramme, club, association, shortcode, block
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Créez des organigrammes de club ou d'association, avec un bureau, des membres et des groupes.

== Description ==

Organigramme affiche un poster : bandeau, cartes avec initiales, arbre hiérarchique et colonnes de groupes.

Trois mises en page :

* Hiérarchie — une personne principale, un lien pointillé optionnel, puis une rangée.
* Ligne — des cartes côte à côte, par exemple des membres d'honneur.
* Groupes — des colonnes (diplômes, formations, équipes), avec une personne principale facultative. Chaque groupe a sa couleur et 1 ou 2 colonnes.

Affichage :

* Shortcode `[organigramme id="123"]`
* Bloc Gutenberg « Organigramme »
* Bouton Imprimer via `print="1"` ou le réglage du bloc

Les mises à jour se font depuis les releases GitHub de https://github.com/lebeaudigital/organigramme

== Installation ==

1. Placez le dossier du plugin dans `wp-content/plugins`. Le fichier `organigramme.php` doit être à la racine de ce dossier.
2. Activez Organigramme dans Extensions.
3. Ouvrez le menu Organigrammes.
4. Insérez l'exemple ou créez le vôtre, enregistrez, puis collez le shortcode dans une page.

== Mise à jour ==

Le plugin compare sa version à la dernière release GitHub. Pour publier une mise à jour, augmentez `Version` dans `organigramme.php`, puis publiez une release dont le tag est supérieur (par exemple `v1.0.1`).

Un fichier `.zip` joint à la release est utilisé en priorité. Sinon WordPress télécharge l'archive du tag et la range dans le dossier déjà installé.

Le lien « Vérifier la MàJ » sur l'écran Extensions force une nouvelle lecture de GitHub.

== Changelog ==

= 1.0.0 =
* Première version : éditeur, groupes, shortcode, bloc et mises à jour GitHub.
