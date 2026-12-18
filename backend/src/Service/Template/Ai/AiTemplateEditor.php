<?php

namespace App\Service\Template\Ai;

use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\TemplateRenderException;
use App\Service\Template\TemplateTwig;
use App\Service\Template\TemplateVariables;
use App\Service\Template\Theme;
use App\Service\Template\ThemeService;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Psr\Log\LoggerInterface;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Edits a newsletter email template (Twig) and its theme variables using AI.
 * Nothing is saved here. The caller gets the updated template + variables back.
 */
class AiTemplateEditor
{
    private const int MAX_ATTEMPTS = 2;

    public function __construct(
        #[Autowire(service: 'ai.platform.openresponses.openai')]
        private PlatformInterface $platform,
        #[Autowire('%env(OPENAI_MODEL)%')]
        private string $model,
        #[Autowire('%env(OPENAI_API_KEY)%')]
        private string $apiKey,
        private ThemeService $themeService,
        private HtmlTemplateRenderer $renderer,
        private LoggerInterface $logger,
    ) {}

    /** raw model responses are cut to this length in logs */
    private const int LOG_RESPONSE_LENGTH = 4000;

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->model !== '';
    }

    /**
     * @param array<string, mixed> $values current values of the theme variables
     * @throws AiEditException
     */
    public function edit(string $request, string $template, string $themeSlug, array $values): AiEditResult
    {
        $theme = $this->themeService->getOrDefault($themeSlug);
        $values = $this->themeService->sanitize($theme, $values);

        $messages = new MessageBag(Message::forSystem($this->systemPrompt($theme)));

        $workingTemplate = $template;
        $workingValues = $values;
        $lastMessage = '';
        $error = null;
        $startedAt = microtime(true);
        $log = [
            'theme' => $theme->slug,
            'model' => $this->model,
            'request' => $request,
        ];

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $messages->add(Message::ofUser(
                $error === null
                    ? $this->userPrompt($request, $workingTemplate, $workingValues)
                    : "Your edits made the template fail to render: $error\nFix it. The current template is:\n\n" .
                    LineEditor::numbered($workingTemplate) . "\n\nRespond with the JSON again."
            ));

            try {
                $text = $this->platform->invoke($this->model ?: 'gpt-4.1', $messages)->asText();
            } catch (\Throwable $e) {
                $this->logger->error('AI template edit: request to the AI failed', [
                    ...$log,
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);
                throw new AiEditException('The AI request failed: ' . $e->getMessage(), previous: $e);
            }
            $messages->add(Message::ofAssistant($text));

            try {
                $response = $this->parse($text);
            } catch (AiEditException $e) {
                $this->logger->error('AI template edit: invalid AI response', [
                    ...$log,
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                    'response' => $this->truncate($text),
                ]);
                throw $e;
            }
            $lastMessage = $response['message'];

            try {
                $candidate = LineEditor::apply($workingTemplate, $response['line_edits']);
            } catch (AiEditException $e) {
                $error = $e->getMessage();
                $this->logger->warning('AI template edit: line edits could not be applied', [
                    ...$log,
                    'attempt' => $attempt,
                    'error' => $error,
                    'response' => $this->truncate($text),
                ]);
                continue;
            }

            try {
                $check = new TemplateVariables();
                $check->setThemeValues($this->themeService->resolve($theme, $values));
                $this->renderer->render($candidate, $check);
            } catch (TemplateRenderException $e) {
                $workingTemplate = $candidate;
                $error = $e->getMessage();
                $this->logger->warning('AI template edit: edited template does not render', [
                    ...$log,
                    'attempt' => $attempt,
                    'error' => $error,
                    'response' => $this->truncate($text),
                ]);
                continue;
            }

            $this->logger->info('AI template edit: done', [
                ...$log,
                'attempts' => $attempt,
                'line_edits' => count($response['line_edits']),
                'variables' => array_keys($response['variables']),
                'seconds' => round(microtime(true) - $startedAt, 2),
            ]);

            return new AiEditResult(
                $lastMessage,
                $candidate,
                $this->mergeValues($theme->slug, $values, $response['variables']),
            );
        }

        // could not produce a valid template: keep everything as it was
        $this->logger->error('AI template edit: gave up, the template was not modified', [
            ...$log,
            'attempts' => self::MAX_ATTEMPTS,
            'error' => $error,
            'seconds' => round(microtime(true) - $startedAt, 2),
        ]);

        return new AiEditResult(
            "I couldn't apply that change safely ($error). Your template was not modified.",
            $template,
            $values,
        );
    }

    /**
     * @param array<string, string|int|float> $values
     * @param array<string, mixed> $changes null resets to the default
     * @return array<string, string|int|float>
     */
    private function mergeValues(string $themeSlug, array $values, array $changes): array
    {
        $theme = $this->themeService->getOrDefault($themeSlug);

        foreach ($changes as $name => $value) {
            if ($value === null) {
                unset($values[$name]);
                continue;
            }
            $variable = $theme->getVariable((string)$name);
            $clean = $variable?->sanitize($value);
            if ($clean !== null) {
                $values[$name] = $clean;
            }
        }

        return $values;
    }

    /**
     * @return array{message: string, line_edits: list<array{start_line: int, end_line: int, new_text: string}>, variables: array<string, mixed>}
     */
    private function parse(string $text): array
    {
        $text = trim($text);
        // models sometimes wrap JSON in a code fence
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/s', $text, $m) === 1) {
            $text = $m[1];
        }

        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw new AiEditException('The AI returned an invalid response');
        }

        $edits = [];
        $rawEdits = is_array($data['line_edits'] ?? null) ? $data['line_edits'] : [];
        foreach ($rawEdits as $edit) {
            if (!is_array($edit) || !is_int($edit['start_line'] ?? null) || !is_int($edit['end_line'] ?? null)) {
                throw new AiEditException('The AI returned an invalid line edit');
            }
            $edits[] = [
                'start_line' => $edit['start_line'],
                'end_line' => $edit['end_line'],
                'new_text' => is_string($edit['new_text'] ?? null) ? $edit['new_text'] : '',
            ];
        }

        return [
            'message' => is_string($data['message'] ?? null) ? $data['message'] : '',
            'line_edits' => $edits,
            'variables' => is_array($data['variables'] ?? null) ? $data['variables'] : [],
        ];
    }

    private function systemPrompt(Theme $theme): string
    {
        $themeName = $theme->name;
        $variablesJson = json_encode($theme->variables, JSON_THROW_ON_ERROR);
        $exampleVariable = $theme->variables[0]->name ?? 'variable_name';
        $twigVariables = implode(', ', array_keys(get_object_vars(new TemplateVariables())));
        $twigTags = implode(', ', TemplateTwig::TAGS);
        $twigFilters = implode(', ', TemplateTwig::FILTERS);
        $twigFunctions = implode(', ', TemplateTwig::FUNCTIONS);

        return <<<PROMPT
You are an email design assistant inside Hyvor Post, a newsletter platform.
You edit the HTML email template (Twig) of a newsletter and the values of its theme variables, following the user's request.

# Template
- It is a Twig template that renders a full HTML email.
- Available Twig variables: $twigVariables.
  `content` is the newsletter body HTML (use `{{ content | raw }}`). Keep `{{ content | raw }}`, the unsubscribe link, and the footer.
- Theme variables (listed below) are also Twig variables with the same name, for example `{{ $exampleVariable }}`.
  Each theme defines its own variables: only the ones listed below exist.
  Prefer using them over hard-coded values, so the user can still tweak the design from the settings.
- Email clients are limited: use table-safe, inline-friendly CSS. No JavaScript, no external CSS, no CSS variables.
- The template may be wrapped in `{% apply inline_css %}...{% endapply %}`. Keep that if present.
- It runs in a Twig sandbox and must be self-contained: nothing can be included, imported, or extended.
  Allowed tags: $twigTags. Filters: $twigFilters. Functions: $twigFunctions.

# Theme variables (theme: $themeName)
Each has a name, type, description, default, and constraints. Only these can be changed:
$variablesJson

# How to respond
Respond with ONLY a JSON object (no markdown, no code fence):
{
  "message": "a short, friendly explanation of what you did (or an answer, if the user only asked a question)",
  "line_edits": [{"start_line": 1, "end_line": 1, "new_text": "replacement text"}],
  "variables": {"$exampleVariable": "new value"}
}

Rules for line_edits:
- The template is shown with line numbers as `N| text`. Do not include the `N| ` prefix in new_text.
- An edit replaces lines start_line..end_line (inclusive) with new_text (multiple lines separated by "\\n").
- Line numbers always refer to the template as shown to you. Edits must not overlap.
- Delete lines: new_text = "". Insert before line N: start_line = N, end_line = N - 1.
  Append at the end: start_line = line count + 1, end_line = line count.
- Make the smallest edits that do the job. Never resend the whole template for a small change.
- Use [] when no template change is needed.

Rules for variables:
- Only include variables you change. A value must respect its type and constraints.
- Use null to reset a variable to its default.
- If the user asks to change something a variable controls, change the variable instead of the template.
PROMPT;
    }

    /**
     * @param array<string, string|int|float> $values
     */
    private function userPrompt(string $request, string $template, array $values): string
    {
        $valuesJson = json_encode($values === [] ? new \stdClass() : $values, JSON_THROW_ON_ERROR);

        return "Current values of theme variables (missing ones use their defaults):\n$valuesJson\n\n" .
            "Current template:\n" . LineEditor::numbered($template) . "\n\n" .
            "User request:\n$request";
    }

    private function truncate(string $text): string
    {
        return mb_strlen($text) > self::LOG_RESPONSE_LENGTH
            ? mb_substr($text, 0, self::LOG_RESPONSE_LENGTH) . '…'
            : $text;
    }
}
