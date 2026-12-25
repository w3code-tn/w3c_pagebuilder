# Page Builder (w3c_pagebuilder)

## Français

Extension TYPO3 qui ajoute une palette d'éléments de contenu à droite des modules « Mise en page » et « Prévisualisation » (« Page » et « Voir » dans TYPO3 13). Glissez une icône dans la page pour créer un contenu à cet endroit.

![La palette dépliée dans le module « Mise en page », pendant un glisser-déposer](Documentation/Images/page_module.png)

### Installation

```bash
composer require w3code/w3c-pagebuilder
```

Compatible avec TYPO3 13.4 et 14.3, PHP 8.2 à 8.4.

### Utilisation

- **À la souris** : glissez un élément de la palette vers un emplacement de la page. Le formulaire de création de TYPO3 s'ouvre. Rien n'est créé tant que vous n'enregistrez pas (sauf les conteneurs, voir plus bas).
- **Au clic ou au clavier** : choisissez un élément, puis son emplacement. Au clavier, passez d'un emplacement à l'autre avec Tab ou les flèches, validez avec Entrée, annulez avec Échap.
- **Noms des éléments** : ils s'affichent au survol. Le bouton en haut de la palette les affiche en permanence ; ce choix est mémorisé dans le navigateur.

La palette reprend les éléments de l'assistant « Créer un nouveau contenu » de TYPO3. Les droits de l'utilisateur, le TSconfig et les restrictions des colonnes s'appliquent donc aussi à la palette. Elle ne s'affiche pas si l'utilisateur ne peut pas créer de contenu sur la page.

### Conteneurs en colonnes

Avec l'extension [`b13/container`](https://extensions.typo3.org/extension/container), la palette contient un bloc « Colonnes » : 50/50, 33/33/33, 33/66 et 66/33.

```bash
composer require b13/container
vendor/bin/typo3 extension:setup
```

- Un conteneur est créé dès qu'il est déposé, sans formulaire. Glissez ensuite des éléments dans ses colonnes.
- Sur le site, les colonnes sont côte à côte à partir de 48rem (768 px) et l'une sous l'autre en dessous. L'espace entre elles se règle en CSS : `--w3c-container-gap: 2rem`.
- L'affichage utilise `lib.contentElement`, fourni par `fluid_styled_content` ou par le thème du site.
- Les éditeurs doivent avoir le droit de créer ces types de contenu dans leur groupe.

Pour retirer un conteneur de la palette et de l'assistant, dans le TSconfig de la page :

```
mod.wizards.newContentElement.wizardItems.w3c_pagebuilder.removeItems := addToList(w3c_container_33_33_33)
```

### Module « Prévisualisation »

![Les emplacements entre les contenus du site, y compris dans les colonnes](Documentation/Images/preview_module.png)

Ce module fait partie de l'extension système `typo3/cms-viewpage`, à installer si elle manque :

```bash
composer require typo3/cms-viewpage
```

Les emplacements s'affichent au-dessus de la page du site, entre ses contenus. Deux conditions pour les trouver :

- les contenus gardent l'ancre de TYPO3 (`id="c123"`), comme avec `fluid_styled_content` ;
- le site a le même domaine que le backend, sinon le navigateur interdit de lire la page.

Les colonnes sans contenu visible, ou sans ces conditions, sont proposées dans une liste en haut de l'aperçu. L'élément est alors ajouté à la fin de la colonne.

### Configuration

Dans le TSconfig de la page :

```
# Masquer les boutons « Créer un nouveau contenu »
mod.web_layout.pagebuilder.hideNewContentButton = 1

# Ne pas afficher la palette (dans les deux modules)
mod.web_layout.pagebuilder.disabled = 1
```

### Tests

```bash
composer install
composer test
```

Les tests fonctionnels utilisent SQLite : aucune base de données à configurer.

Les changements de chaque version sont dans le [changelog](CHANGELOG.md).

### Licence

Cette extension est sous licence GNU GPL v2 ou ultérieure.

### Auteur

Développé par [W3code](https://www.w3code.tn/), agence TYPO3 à Tunis et à Québec.

---

## English

TYPO3 extension that adds a palette of content elements at the right of the "Layout" and "Preview" modules ("Page" and "View" in TYPO3 13). Drag an icon into the page to create content at that position.

![The expanded palette in the "Layout" module during drag and drop](Documentation/Images/page_module_en.png)

### Installation

```bash
composer require w3code/w3c-pagebuilder
```

Compatible with TYPO3 13.4 and 14.3, PHP 8.2 to 8.4.

### Usage

- **With the mouse**: drag an element from the palette to a position in the page. The TYPO3 form for new content opens. Nothing is created until you save (except containers, see below).
- **With clicks or the keyboard**: choose an element, then its position. With the keyboard, go from one position to the next with Tab or the arrow keys, confirm with Enter, cancel with Escape.
- **Names of the elements**: they are shown on hover. The button at the top of the palette shows them permanently; this choice is stored in the browser.

The palette shows the elements of the "Create new content" wizard of TYPO3. User permissions, TSconfig and column restrictions therefore apply to the palette too. It is not shown if the user cannot create content on the page.

### Column containers

With the extension [`b13/container`](https://extensions.typo3.org/extension/container), the palette has a "Columns" block: 50/50, 33/33/33, 33/66 and 66/33.

```bash
composer require b13/container
vendor/bin/typo3 extension:setup
```

- A container is created as soon as it is dropped, without a form. Then drag elements into its columns.
- On the website, the columns are side by side from 48rem (768 px) and stacked below that width. Set the space between them with CSS: `--w3c-container-gap: 2rem`.
- The rendering uses `lib.contentElement`, from `fluid_styled_content` or the theme of the website.
- Editors need the permission to create these content types in their group.

To remove a container from the palette and the wizard, in the page TSconfig:

```
mod.wizards.newContentElement.wizardItems.w3c_pagebuilder.removeItems := addToList(w3c_container_33_33_33)
```

### "Preview" module

![The positions between the content elements of the website, including in columns](Documentation/Images/preview_module_en.png)

This module is part of the system extension `typo3/cms-viewpage`. Install it if it is missing:

```bash
composer require typo3/cms-viewpage
```

The positions are shown above the page of the website, between its content elements. They are found under two conditions:

- the content elements keep the anchor of TYPO3 (`id="c123"`), as with `fluid_styled_content`;
- the website has the same domain as the backend, otherwise the browser does not allow reading the page.

Columns without visible content, or where these conditions are not met, are offered in a list at the top of the preview. The element is then added at the end of the column.

### Configuration

In the page TSconfig:

```
# Hide the "Create new content" buttons
mod.web_layout.pagebuilder.hideNewContentButton = 1

# Do not show the palette (in both modules)
mod.web_layout.pagebuilder.disabled = 1
```

### Tests

```bash
composer install
composer test
```

The functional tests use SQLite: no database to set up.

The changes of each version are in the [changelog](CHANGELOG.md).

### License

This extension is licensed under the GNU GPL v2 or later.

### Author

Developed by [W3code](https://www.w3code.tn/), TYPO3 agency in Tunis and Quebec.
