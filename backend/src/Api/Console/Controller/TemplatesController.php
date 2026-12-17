<?php

namespace App\Api\Console\Controller;

use Hyvor\Internal\CloudApi\Scope\PostScope;
use Hyvor\Internal\CloudApi\ConsoleApiAuth\ScopeRequired;
use App\Api\Console\Input\Template\AiEditTemplateInput;
use App\Api\Console\Input\Template\UpdateTemplateInput;
use App\Api\Console\Input\Template\RenderTemplateInput;
use App\Api\Console\Object\TemplateObject;
use App\Entity\Newsletter;
use App\Service\Content\ContentDefaultStyle;
use App\Service\Template\Ai\AiEditException;
use App\Service\Template\Ai\AiTemplateEditor;
use App\Service\Template\Dto\UpdateTemplateDto;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\TemplateRenderException;
use App\Service\Template\TemplateService;
use App\Service\Template\ThemeService;
use App\Service\Template\TemplateVariableService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Nelmio\ApiDocBundle\Attribute\Model;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

class TemplatesController extends AbstractController
{
    public function __construct(
        private TemplateService $templateService,
        private TemplateVariableService $templateVariableService,
        private HtmlTemplateRenderer $htmlTemplateRenderer,
        private ContentDefaultStyle $contentDefaultStyle,
        private ThemeService $themeService,
        private EntityManagerInterface $em,
        private AiTemplateEditor $aiTemplateEditor,
    ) {}

    #[Route('/templates', methods: 'GET')]
    #[ScopeRequired(PostScope::TEMPLATES_READ)]
    #[OA\Get(
        description: 'Get the email template of the newsletter. If the newsletter has not customized its template ' .
            'yet, returns the default template string instead of a template object.',
        summary: 'Get the newsletter template',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the template object. If the newsletter has not customized its template, only the ' .
            '`template` property (the default template string) is present.',
        content: new Model(type: TemplateObject::class),
    )]
    public function get(Newsletter $newsletter): JsonResponse
    {
        $template = $this->templateService->getTemplate($newsletter);

        if (!$template) {
            // Load default template
            return $this->json([
                'template' => $this->templateService->readDefaultTemplate(),
                ...$this->themeData($newsletter),
            ]);
        }

        return $this->json([...(array)new TemplateObject($template), ...$this->themeData($newsletter)]);
    }

    /**
     * @return array{theme: string, theme_variables: array<string, string|int|float>|\stdClass}
     */
    private function themeData(Newsletter $newsletter): array
    {
        return [
            'theme' => $newsletter->getTheme(),
            // object so that an empty list is serialized as {}
            'theme_variables' => $newsletter->getThemeVariables() ?: new \stdClass(),
        ];
    }

    #[Route('/templates', methods: 'PATCH')]
    #[ScopeRequired(PostScope::TEMPLATES_WRITE)]
    #[OA\Patch(
        description: 'Updates (or creates, if none exists) the email template of the newsletter.',
        summary: 'Update the newsletter template',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the updated template object.',
        content: new Model(type: TemplateObject::class),
    )]
    public function update(
        Newsletter $newsletter,
        #[MapRequestPayload] UpdateTemplateInput $input,
    ): JsonResponse {
        $templateString = $input->template ?? $this->templateService->readDefaultTemplate();

        if ($input->has('theme') || $input->has('theme_variables')) {
            $theme = $this->themeService->get($input->has('theme') ? $input->theme : $newsletter->getTheme());
            if ($theme === null) {
                throw new UnprocessableEntityHttpException('Unknown theme');
            }

            $values = $input->has('theme_variables') ? $input->theme_variables : [];
            $clean = $this->themeService->sanitize($theme, $values);
            if (count($clean) !== count($values)) {
                $invalid = array_keys(array_diff_key($values, $clean) + array_filter(
                    $values,
                    fn($v, $k) => ($clean[$k] ?? null) !== $v,
                    ARRAY_FILTER_USE_BOTH,
                ));
                throw new UnprocessableEntityHttpException('Invalid theme variables: ' . implode(', ', $invalid));
            }

            $newsletter->setTheme($theme->slug);
            $newsletter->setThemeVariables($clean);
            $this->em->persist($newsletter);
            $this->em->flush();
        }

        $template = $this->templateService->getTemplate($newsletter);

        if ($template) {
            $updates = new UpdateTemplateDto();
            $updates->template = $templateString;
            $template = $this->templateService->updateTemplate($template, $updates);
        } else {
            $template = $this->templateService->createTemplate($newsletter, $templateString);
        }
        return $this->json([...(array)new TemplateObject($template), ...$this->themeData($newsletter)]);
    }

    #[Route('/templates/themes', methods: 'GET')]
    #[ScopeRequired(PostScope::TEMPLATES_READ)]
    #[OA\Get(
        description: 'Lists the built-in email themes with their template source. Applying a theme replaces ' .
            'the whole template. `variables` defines the settings the theme supports.',
        summary: 'List email themes',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the themes.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'themes', type: 'array', items: new OA\Items(
                    properties: [
                        new OA\Property(property: 'slug', type: 'string'),
                        new OA\Property(property: 'name', type: 'string'),
                        new OA\Property(property: 'description', type: 'string'),
                        new OA\Property(property: 'variables', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(property: 'template', type: 'string'),
                    ],
                    type: 'object',
                )),
            ],
        ),
    )]
    public function themes(): JsonResponse
    {
        return $this->json([
            'themes' => array_map(fn($theme) => [
                'slug' => $theme->slug,
                'name' => $theme->name,
                'description' => $theme->description,
                'variables' => $theme->variables,
                'template' => $this->themeService->read($theme),
            ], $this->themeService->all()),
        ]);
    }

    #[Route('/templates/ai', methods: 'POST')]
    #[ScopeRequired(PostScope::TEMPLATES_WRITE)]
    #[OA\Post(
        description: 'Asks the AI to edit the given template and theme variables. Nothing is saved: ' .
            'the updated template and theme variables are returned for the client to preview and save.',
        summary: 'Edit the template with AI',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the AI message and the updated template and theme variables.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'message', type: 'string'),
                new OA\Property(property: 'template', type: 'string'),
                new OA\Property(property: 'theme_variables', type: 'object'),
            ],
        ),
    )]
    public function ai(#[MapRequestPayload] AiEditTemplateInput $input): JsonResponse
    {
        if (!$this->aiTemplateEditor->isConfigured()) {
            throw new UnprocessableEntityHttpException('The AI editor is not configured on this server.');
        }

        set_time_limit(0);

        try {
            $result = $this->aiTemplateEditor->edit(
                $input->message,
                $input->template,
                $input->theme,
                $input->theme_variables,
            );
        } catch (AiEditException $e) {
            throw new HttpException(502, $e->getMessage());
        }

        return $this->json([
            'message' => $result->message,
            'template' => $result->template,
            'theme_variables' => $result->themeVariables ?: new \stdClass(),
        ]);
    }

    #[Route('/templates/render', methods: 'POST')]
    #[ScopeRequired(PostScope::TEMPLATES_READ)]
    #[OA\Post(
        description: 'Renders the given (or the newsletter\'s current) email template to HTML, using sample content.',
        summary: 'Render a template preview',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the rendered HTML.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'html', type: 'string'),
            ],
        ),
    )]
    public function preview(
        Newsletter $newsletter,
        #[MapRequestPayload] RenderTemplateInput $input,
    ): JsonResponse {
        $subject = ContentDefaultStyle::SUBJECT;
        $defaultContentHtml = $this->contentDefaultStyle->html();

        $variables = $this->templateVariableService->variablesFromNewsletter($newsletter);
        $variables->subject = $subject;
        $variables->content = $defaultContentHtml;

        $theme = $this->themeService->getOrDefault($input->theme ?? $newsletter->getTheme());
        $values = $input->theme_variables ?? ($input->theme === null ? $newsletter->getThemeVariables() : []);
        $this->templateVariableService->applyTheme($variables, $theme, $values);

        $template = $input->template ?? $this->templateService->getTemplateStringFromNewsletter($newsletter);

        try {
            $html = $this->htmlTemplateRenderer->render($template, $variables);
        } catch (TemplateRenderException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }

        return $this->json(['html' => $html]);
    }
}
