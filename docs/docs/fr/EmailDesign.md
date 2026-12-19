# Design des e-mails

Lorsque vous envoyez un numéro à vos abonnés, Hyvor Post « génère » ce numéro à l'aide d'un modèle. Par défaut, Hyvor Post utilise un modèle d'e-mail par défaut. Son design est simple et peut être adapté à vos besoins dans **Console &rarr; Paramètres &rarr; Modèle d'e-mail**.

<h2 id="custom">Modèles personnalisés</h2>

Pour la plupart des utilisateurs, les options de personnalisation de base proposées dans les paramètres suffisent. Cependant, si vous souhaitez créer un modèle d'e-mail entièrement personnalisé, vous pouvez créer un nouveau modèle personnalisé.

Nous utilisons le moteur de templates <a href="https://twig.symfony.com/" target="_blank">Twig</a> pour les modèles. Si vous connaissez le HTML, vous pouvez facilement créer un modèle personnalisé.

<h2 id="variables">Variables</h2>

Les variables suivantes sont transmises au modèle :

```json
{
    // code de langue à utiliser dans la balise <html>
    "lang": "en",

    // objet de l'e-mail à utiliser dans la balise <title>
    "subject": "Most popular blog posts of the week",

    // contenu au format HTML
    "content": "<p>...</p>",

    // en-tête
    "logo": "https://example.com/logo.png",
    "logo_alt": "Hyvor Post",
    "brand": "Hyvor Post",
    "brand_url": "https://example.com",

    // pied de page
    "address": "10 Rue de Penthièvre, 75008 Paris, France",
    "unsubscribe_url": "https://example.com/unsubscribe",
    "unsubscribe_text": "Unsubscribe",

    // couleurs au format HEX
    "color_accent": "#007bff",
    "color_background": "#f8f9fa",
    "color_text": "#000000",
    "color_box_background": "#ffffff",
    "color_box_radius": "5px",
    "color_box_shadow": "0 0 10px rgba(0, 0, 0, 0.1)",
    "color_box_border": "1px solid #e9ecef",

    // listes du numéro en cours
    "lists": ["Physics", "Mathematics"]
}
```

<h3 id="example">Exemple</h3>

Voici un exemple très simple d'utilisation de ces variables dans un modèle :

```twig
<!DOCTYPE html>
<html lang="{{ lang }}">
<head>
    <meta charset="UTF-8">
    <title>{{ subject }}</title>
</head>
<body>
    {{ content | raw }}
</body>
</html>
```

Notez que toutes les variables sont échappées par défaut. Vous devez donc utiliser `{{ content | raw }}` pour afficher le contenu en HTML. Consultez <a href="https://twig.symfony.com/doc/3.x/templates.html" target="_blank">Twig for Template Designers</a> pour plus d'informations.

<h3 id="twig">Fonctionnalités Twig autorisées</h3>

Pour des raisons de sécurité, les modèles sont rendus dans un bac à sable (sandbox) qui n'autorise que les fonctionnalités Twig suivantes :

- **Balises :** `apply`, `do`, `for`, `if`, `set`, `with`
- **Filtres :** `abs`, `batch`, `capitalize`, `column`, `date`, `date_modify`, `default`, `escape` (ou `e`), `filter`, `find`, `first`, `format`, `inline_css`, `join`, `json_encode`, `keys`, `last`, `length`, `lower`, `map`, `merge`, `nl2br`, `number_format`, `raw`, `reduce`, `replace`, `reverse`, `round`, `slice`, `sort`, `split`, `striptags`, `title`, `trim`, `upper`, `url_encode`
- **Fonctions :** `cycle`, `date`, `max`, `min`, `random`, `range`
- **Tests :** `defined`, `empty`, `null`, `even`, `odd`, `iterable`, `divisible by`, `same as`

Les filtres qui prennent une fonction (`map`, `filter`, `reduce`, `find`, `sort`) n'acceptent que des fonctions fléchées, comme `items | map(item => item | upper)`. Tout le reste, y compris `include`, `extends`, `block` et `constant`, n'est pas disponible. Si votre modèle utilise une fonctionnalité non autorisée, l'aperçu et l'envoi d'e-mails avec ce modèle échouent avec une erreur.

<h2 id="custom-html">Twig dans les blocs HTML personnalisés</h2>

Les blocs HTML personnalisés dans le contenu d'un numéro peuvent afficher les [variables du modèle](#variables). Par exemple, pour ajouter un lien de désinscription dans le contenu :

```html
<a href="{{ unsubscribe_url }}">Se désinscrire de {{ name }}</a>
```

Pour des raisons de sécurité, les blocs HTML personnalisés sont rendus dans un bac à sable qui n'autorise qu'un petit sous-ensemble de Twig :

- **Balises :** `if` et `for`
- **Filtres :** `escape` (ou `e`), `raw`, `date`, `default`, `url_encode`, `json_encode`
- **Tests :** `defined`, `empty`, `null`, `even`, `odd`, `iterable`, `divisible by`, `same as`

Tout le reste n'est pas disponible. Si un bloc HTML personnalisé utilise une fonctionnalité non autorisée, le bloc affiche une erreur de rendu. Si vous avez besoin de plus, utilisez plutôt un [modèle personnalisé](#custom).
