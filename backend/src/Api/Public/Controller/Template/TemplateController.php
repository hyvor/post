<?php

namespace App\Api\Public\Controller\Template;

use App\Api\Public\Input\RetrieveContentHtmlInput;
use App\Api\Public\Input\TemplateRenderWithInput;
use App\Service\Content\ContentService;
use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\TemplateService;
use App\Service\Template\TemplateVariables;
use App\Service\Template\ThemeService;
use Hyvor\Internal\Http\Exceptions\HttpException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

class TemplateController extends AbstractController
{
    public function __construct(
        private HtmlTemplateRenderer $renderer,
        private TemplateService $templateService,
        private ContentService $contentService,
        private ThemeService $themeService,
    ) {
    }


    #[Route('/template/with', methods: 'POST')]
    public function renderWith(#[MapRequestPayload] TemplateRenderWithInput $input): JsonResponse
    {
        $variables = new TemplateVariables();
        $variablesInput = $input->variables;
        $variablesInput = json_decode($variablesInput, true);

        if (!is_array($variablesInput)) {
            throw new HttpException('Invalid template variables');
        }

        // known template variables are set directly, the rest are theme variables
        $themeValues = [];
        foreach ($variablesInput as $key => $value) {
            if (property_exists($variables, (string)$key)) {
                $variables->$key = $value;
            } elseif (is_scalar($value)) {
                $themeValues[(string)$key] = (string)$value;
            }
        }
        $variables->setThemeValues($themeValues);

        $html = $this->renderer->render($input->template, $variables);

        return $this->json(['html' => $html]);
    }

    #[Route('/template/default', methods: 'GET')]
    public function defaultTemplate(): JsonResponse
    {
        $rawTemplate = $this->templateService->readDefaultTemplate();
        $defaults = new TemplateVariables();
        $theme = $this->themeService->getOrDefault(ThemeService::DEFAULT_THEME);

        return new JsonResponse([
            'template' => $rawTemplate,
            'variables' => [...get_object_vars($defaults), ...$this->themeService->resolve($theme, [])],
        ]);
    }

    #[Route('/template/content', methods: 'POST')]
    public function retrieveContentHtml(#[MapRequestPayload] RetrieveContentHtmlInput $input): JsonResponse
    {
        $contentHtml = $this->contentService->getHtmlFromJson($input->content);
        return new JsonResponse([
            'html' => $contentHtml
        ]);
    }
}
