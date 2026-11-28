# Organigramme

Extension WordPress pour composer un organigramme de club ou d'association : bureau en arbre, ligne de membres, et groupes en colonnes (diplômes, formations, équipes).

Dépôt : https://github.com/lebeaudigital/organigramme

## Utilisation

1. Activez l'extension.
2. Menu **Organigrammes**.
3. **Insérer l'exemple du visuel** reproduit un organigramme complet, que vous pouvez ensuite modifier.
4. Collez le shortcode dans une page, ou ajoutez le bloc **Organigramme**.

```
[organigramme id="123"]
[organigramme id="123" print="1"]
```

Sans `id`, le shortcode affiche le dernier organigramme publié.

Chaque groupe a un titre, une couleur et un nombre de colonnes (1 ou 2). La couleur teinte la pastille et les initiales.

## Mise à jour GitHub

Même principe que BeauBot, CF7 Magic Wizard, CF7 SMTP, CF7 Webhook et CRM CF7.

1. Montez la version dans l'en-tête de `organigramme.php` et dans `ORGANIGRAMME_VERSION`.
2. Publiez une release GitHub avec un tag supérieur, par exemple `v1.0.1`.
3. Les sites proposent la mise à jour dans **Extensions**. Le lien **Vérifier la MàJ** force la lecture de la release.

Si la release contient un asset `.zip`, c'est lui qui est téléchargé. Sinon l'archive du tag est renommée pour remplacer le dossier déjà installé.

Le dossier installé peut porter un autre nom : la mise à jour suit le dossier d'où le plugin est chargé.
