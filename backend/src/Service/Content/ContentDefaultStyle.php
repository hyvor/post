<?php

namespace App\Service\Content;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ContentDefaultStyle
{

    /** subject of the sample newsletter in content-styles.html, for previews */
    public const string SUBJECT = 'The day the tide went out too far';

    /** memoized result of html(): the sample content never changes at runtime */
    private ?string $html = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
        private ContentService $contentService,
    )
    {
    }

    public function read(): string
    {
        return (string)file_get_contents($this->projectDir . '/templates/newsletter/content-styles.html');
    }

    public function json(): string
    {
        return $this->contentService->getJsonFromHtml($this->read());
    }

    public function html(): string
    {
        return $this->html ??= $this->contentService->getHtmlFromJson($this->json());
    }

}
