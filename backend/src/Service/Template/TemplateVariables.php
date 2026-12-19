<?php

namespace App\Service\Template;

// https://hyvor.com/post/docs/email-templates
use App\Service\Newsletter\NewsletterDefaults;

class TemplateVariables
{

    public function __construct(
        // language code to be used in <html> tag
        public string $lang = NewsletterDefaults::TEMPLATE_LANG,

        // text direction (ltr or rtl) to be used in <html> tag
        public string $direction = 'ltr',

        // subject of the email to be used in <title> tag
        public string $subject = '',

        // content in HTML format
        public string $content = '',

        // header
        public string $name = '',
        public string $subdomain = '',
        public string $brand_logo = '',
        public string $brand_logo_alt = '',
        public string $brand_url = '',

        // footer
        public string $address = '',
        public string $unsubscribe_url = '',
        public string $unsubscribe_text = '',
        public bool   $branding = true
    )
    {
    }

    /**
     * Values of the theme's own variables (colors, fonts, etc.), by name.
     * Each theme defines its own set, see Theme.
     *
     * @var array<string, string>
     */
    private array $themeValues = [];

    /**
     * @return array<string, string>
     */
    public function getThemeValues(): array
    {
        return $this->themeValues;
    }

    /**
     * @param array<string, string> $values
     */
    public function setThemeValues(array $values): void
    {
        $this->themeValues = $values;
    }

    /**
     * Twig context: theme values and the template variables above. On a name clash, the
     * template variables win (themes cannot define reserved names, but rendering arbitrary values is allowed).
     *
     * @return array<string, mixed>
     */
    public function toTwigContext(): array
    {
        $variables = get_object_vars($this);
        unset($variables['themeValues']);
        return [...$this->themeValues, ...$variables];
    }

}
