<?php

namespace App\Service\Template;

use App\Entity\Issue;
use App\Entity\Newsletter;
use App\Entity\Send;
use App\Entity\SendingProfile;
use App\Service\Content\ContentService;
use App\Service\Content\CustomHtmlTwigProcessor;
use App\Service\Newsletter\NewsletterDefaults;
use App\Service\Newsletter\NewsletterService;
use App\Service\SendingProfile\SendingProfileService;
use Hyvor\Internal\Util\Crypt\Encryption;

class TemplateVariableService
{
    public function __construct(
        private ContentService            $contentService,
        private NewsletterService         $newsletterService,
        private SendingProfileService     $sendingProfileService,
        private Encryption                $encryption,
        private ThemeService              $themeService,
    ) {
    }

    /**
     * Only the design variables of the newsletter's theme (no sending profile lookups)
     */
    public function designVariablesFromNewsletter(Newsletter $newsletter): TemplateVariables
    {
        $variables = new TemplateVariables();
        $this->applyTheme(
            $variables,
            $this->themeService->getOrDefault($newsletter->getTheme()),
            $newsletter->getThemeVariables()
        );
        return $variables;
    }

    public function variablesFromNewsletter(Newsletter $newsletter): TemplateVariables
    {
        $meta = $newsletter->getMeta();

        $variables = new TemplateVariables(
            lang: $newsletter->getLanguageCode() ?? 'en',
            direction: $newsletter->isRtl() ? 'rtl' : 'ltr',
            subject: '',
            content: '',

            name: $newsletter->getName(),
            subdomain: $newsletter->getSubdomain(),
            brand_logo: '',
            brand_logo_alt: $newsletter->getName(),
            brand_url: '',

            address: $meta->address ?? '',
            unsubscribe_url: '',
            unsubscribe_text: $meta->unsubscribe_text ?? 'Unsubscribe',
            branding: $meta->branding,
        );

        $this->applyTheme(
            $variables,
            $this->themeService->getOrDefault($newsletter->getTheme()),
            $newsletter->getThemeVariables()
        );

        return $this->setVariablesFromSendingProfile(
            $variables,
            $this->sendingProfileService->getCurrentDefaultSendingProfileOfNewsletter($newsletter)
        );
    }

    /**
     * Applies the values of a theme's variables (stored values over the theme's defaults).
     *
     * @param array<string, mixed> $stored
     */
    public function applyTheme(TemplateVariables $variables, Theme $theme, array $stored): void
    {
        foreach ($this->themeService->resolve($theme, $stored) as $name => $value) {
            if (property_exists($variables, $name)) {
                $variables->{$name} = $value;
            }
        }
    }

    public function variablesFromIssue(Issue $issue): TemplateVariables
    {
        $variables = $this->variablesFromNewsletter($issue->getNewsletter());

        $issueSendingProfile = $issue->getSendingProfile();
        $variables = $this->setVariablesFromSendingProfile($variables, $issueSendingProfile);

        $variables->subject = (string)$issue->getSubject();
        $variables->unsubscribe_url = $this->getArchiveUnsubscribeUrl($issue->getNewsletter());

        // Generate HTML from content with Twig processing in CustomHtml blocks
        $variables->content = $this->contentService->getHtmlFromJson(
            $issue->getContent() ?? ContentService::DEFAULT_CONTENT,
            $variables
        );

        return $variables;
    }

    public function variablesFromSend(Send $send): TemplateVariables
    {
        $issue = $send->getIssue();
        $variables = $this->variablesFromIssue($issue);
        $variables->unsubscribe_url = $this->getArchiveUnsubscribeUrl($send->getNewsletter(), $send->getId());

        // Re-render content with send-specific variables (e.g., unsubscribe_url)
        $variables->content = $this->contentService->getHtmlFromJson(
            $issue->getContent() ?? ContentService::DEFAULT_CONTENT,
            $variables
        );

        return $variables;
    }

    private function setVariablesFromSendingProfile(TemplateVariables $variables, SendingProfile $sendingProfile): TemplateVariables
    {
        $variables->name = $sendingProfile->getBrandName() ?: ($sendingProfile->getFromName() ?: $variables->name);
        $variables->brand_logo = $sendingProfile->getBrandLogo() ?: $variables->brand_logo;
        $variables->brand_logo_alt = $sendingProfile->getBrandName() ?: $variables->brand_logo_alt;
        $variables->brand_url = $sendingProfile->getBrandUrl() ?: $variables->brand_url;

        return $variables;
    }

    private function getArchiveUnsubscribeUrl(Newsletter $newsletter, ?int $sendId = null): string
    {
        return $this->newsletterService->getArchiveUrl($newsletter) . '/unsubscribe?token=' . ($sendId ? $this->encryption->encrypt($sendId) : 'preview');
    }
}
