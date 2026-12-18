<?php

namespace App\Tests\Service\Template;

use App\Service\Template\Ai\AiEditException;
use App\Service\Template\Ai\AiTemplateEditor;
use App\Service\Template\Ai\LineEditor;
use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\ThemeService;
use App\Tests\Case\KernelTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\AI\Platform\Test\MockPlatformFactory;

#[CoversClass(AiTemplateEditor::class)]
#[CoversClass(LineEditor::class)]
class AiTemplateEditorTest extends KernelTestCase
{
    /**
     * @param string|\Closure $response
     */
    private function editor(string|\Closure $response): AiTemplateEditor
    {
        $renderer = $this->container->get(HtmlTemplateRenderer::class);
        $themes = $this->container->get(ThemeService::class);
        assert($renderer instanceof HtmlTemplateRenderer && $themes instanceof ThemeService);

        return new AiTemplateEditor(MockPlatformFactory::createPlatform($response), 'gpt-test', 'key', $themes, $renderer);
    }

    public function test_line_editor(): void
    {
        $text = "a\nb\nc\nd";

        $this->assertSame("a\nB1\nB2\nd", LineEditor::apply($text, [['start_line' => 2, 'end_line' => 3, 'new_text' => "B1\nB2"]]));
        $this->assertSame("a\nc\nd", LineEditor::apply($text, [['start_line' => 2, 'end_line' => 2, 'new_text' => '']]));
        $this->assertSame("a\nX\nb\nc\nd", LineEditor::apply($text, [['start_line' => 2, 'end_line' => 1, 'new_text' => 'X']]));
        $this->assertSame("a\nb\nc\nd\nE", LineEditor::apply($text, [['start_line' => 5, 'end_line' => 4, 'new_text' => 'E']]));
        // multiple edits use original line numbers
        $this->assertSame("A\nb\nc\nD", LineEditor::apply($text, [
            ['start_line' => 4, 'end_line' => 4, 'new_text' => 'D'],
            ['start_line' => 1, 'end_line' => 1, 'new_text' => 'A'],
        ]));
        $this->assertSame("1| a\n2| b", LineEditor::numbered("a\nb"));
    }

    public function test_line_editor_overlap(): void
    {
        $this->expectException(AiEditException::class);
        LineEditor::apply("a\nb\nc", [
            ['start_line' => 1, 'end_line' => 2, 'new_text' => 'x'],
            ['start_line' => 2, 'end_line' => 3, 'new_text' => 'y'],
        ]);
    }

    public function test_line_editor_out_of_range(): void
    {
        $this->expectException(AiEditException::class);
        LineEditor::apply("a\nb", [['start_line' => 3, 'end_line' => 5, 'new_text' => 'x']]);
    }

    public function test_edit_template_and_variables(): void
    {
        $editor = $this->editor(json_encode([
            'message' => 'Done',
            'line_edits' => [['start_line' => 1, 'end_line' => 1, 'new_text' => '<h1 style="color:{{ color_moon }}">{{ subject }}</h1>']],
            'variables' => ['color_moon' => '#ff0000', 'glow' => 5, 'content_width' => 999, 'color_box' => '#000000', 'font_body' => null],
        ], JSON_THROW_ON_ERROR));

        $result = $editor->edit('make it red', "<h1>{{ subject }}</h1>\n{{ content | raw }}", 'midnight', ['font_body' => 'Arial']);

        $this->assertSame('Done', $result->message);
        $this->assertSame("<h1 style=\"color:{{ color_moon }}\">{{ subject }}</h1>\n{{ content | raw }}", $result->template);
        // content_width 999 (out of range) and color_box (not a midnight variable) are ignored, font_body is reset
        $this->assertSame(['color_moon' => '#ff0000', 'glow' => 5], $result->themeVariables);
    }

    public function test_retries_when_template_does_not_render(): void
    {
        $calls = 0;
        $editor = $this->editor(function () use (&$calls): string {
            $calls++;
            return (string)($calls === 1
                ? json_encode(['message' => 'Oops', 'line_edits' => [['start_line' => 1, 'end_line' => 1, 'new_text' => '{% if %}']]])
                : json_encode(['message' => 'Fixed', 'line_edits' => [['start_line' => 1, 'end_line' => 1, 'new_text' => '<p>ok</p>']]]));
        });

        $result = $editor->edit('change', '<p>x</p>', 'hyvor-ish', []);

        $this->assertSame(2, $calls);
        $this->assertSame('Fixed', $result->message);
        $this->assertSame('<p>ok</p>', $result->template);
    }

    public function test_keeps_template_when_ai_keeps_failing(): void
    {
        $editor = $this->editor(json_encode(['message' => 'x', 'line_edits' => [['start_line' => 1, 'end_line' => 1, 'new_text' => '{% if %}']]], JSON_THROW_ON_ERROR));

        $result = $editor->edit('change', '<p>x</p>', 'hyvor-ish', []);

        $this->assertSame('<p>x</p>', $result->template);
        $this->assertStringContainsString('not modified', $result->message);
    }

    public function test_code_fenced_json_is_accepted(): void
    {
        $editor = $this->editor("```json\n" . json_encode(['message' => 'Hi', 'line_edits' => [], 'variables' => []]) . "\n```");

        $this->assertSame('Hi', $editor->edit('hello', '<p>x</p>', 'hyvor-ish', [])->message);
    }

    public function test_invalid_json(): void
    {
        $this->expectException(AiEditException::class);
        $this->editor('not json')->edit('hello', '<p>x</p>', 'hyvor-ish', []);
    }
}
