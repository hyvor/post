# Email Design

When you send an issue to your subscribers, Hyvor Post "renders" the issue using a template. By default, Hyvor Post uses a default email template. Its design is simple and can be customized for your needs at **Console &rarr; Settings &rarr; Email Template**.

<h2 id="custom">Custom Templates</h2>

For most users, the basic customization options provided in the settings are enough. However, if you want to create a completely custom email template, you can do so by creating a new custom template.

We use <a href="https://twig.symfony.com/" target="_blank">Twig</a> templating engine for templates. If you are familiar with HTML, you can easily create a custom template.

<h2 id="variables">Variables</h2>

The following variables are passed to the template:

```json
{
    // language code to be used in <html> tag
    "lang": "en",

    // subject of the email to be used in <title> tag
    "subject": "Most popular blog posts of the week",

    // content in HTML format
    "content": "<p>...</p>",

    // header
    "logo": "https://example.com/logo.png",
    "logo_alt": "Hyvor Post",
    "brand": "Hyvor Post",
    "brand_url": "https://example.com",

    // footer
    "address": "10 Rue de Penthièvre, 75008 Paris, France",
    "unsubscribe_url": "https://example.com/unsubscribe",
    "unsubscribe_text": "Unsubscribe",

    // colors in HEX format
    "color_accent": "#007bff",
    "color_background": "#f8f9fa",
    "color_text": "#000000",
    "color_box_background": "#ffffff",
    "color_box_radius": "5px",
    "color_box_shadow": "0 0 10px rgba(0, 0, 0, 0.1)",
    "color_box_border": "1px solid #e9ecef",

    // lists of the current issue
    "lists": ["Physics", "Mathematics"]
}
```

<h3 id="example">Example</h3>

Here is a very basic example of how to use these variables in a template:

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

Note that all variables are escaped by default. Hence, you need to use `{{ content | raw }}` to render the content as HTML. See <a href="https://twig.symfony.com/doc/3.x/templates.html" target="_blank">Twig for Template Designers</a> for more information.

<h3 id="twig">Allowed Twig features</h3>

For security, templates are rendered in a sandbox that only allows the following Twig features:

- **Tags:** `apply`, `do`, `for`, `if`, `set`, `with`
- **Filters:** `abs`, `batch`, `capitalize`, `column`, `date`, `date_modify`, `default`, `escape` (or `e`), `filter`, `find`, `first`, `format`, `inline_css`, `join`, `json_encode`, `keys`, `last`, `length`, `lower`, `map`, `merge`, `nl2br`, `number_format`, `raw`, `reduce`, `replace`, `reverse`, `round`, `slice`, `sort`, `split`, `striptags`, `title`, `trim`, `upper`, `url_encode`
- **Functions:** `cycle`, `date`, `max`, `min`, `random`, `range`
- **Tests:** `defined`, `empty`, `null`, `even`, `odd`, `iterable`, `divisible by`, `same as`

Filters that take a function (`map`, `filter`, `reduce`, `find`, `sort`) only accept arrow functions, like `items | map(item => item | upper)`. Everything else, including `include`, `extends`, `block`, and `constant`, is not available. If your template uses something that is not allowed, previewing and sending emails with it fails with an error.

<h2 id="custom-html">Twig in custom HTML blocks</h2>

Custom HTML blocks in an issue's content can print the [template variables](#variables). For example, to add an unsubscribe link inside the content:

```html
<a href="{{ unsubscribe_url }}">Unsubscribe from {{ name }}</a>
```

For security, custom HTML blocks are rendered in a sandbox that only allows a small subset of Twig:

- **Tags:** `if` and `for`
- **Filters:** `escape` (or `e`), `raw`, `date`, `default`, `url_encode`, `json_encode`
- **Tests:** `defined`, `empty`, `null`, `even`, `odd`, `iterable`, `divisible by`, `same as`

Everything else is not available. If a custom HTML block uses something that is not allowed, the block shows a rendering error. If you need more, use a [custom template](#custom) instead.
