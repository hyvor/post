<?php

namespace App\Tests\Api\Console\Template;

use App\Service\Template\Ai\AiEditResult;
use App\Service\Template\Ai\AiTemplateEditor;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\NewsletterFactory;

class RenderTemplateTest extends WebTestCase
{
    public function test_render_template(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/templates/render',
            [
                'template' => '<!DOCTYPE html>
<html lang="{{ lang }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ subject }}</title>

    <style>
        * {
            box-sizing: border-box;
        }
    </style>
</head>

<body style="
    margin: 0;
    padding: 20px;
    font-family: {{ font_family }};
    font-size: {{ font_size }};
    font-weight: {{ font_weight }};
    line-height: {{ font_line_height }};
    background-color: {{ color_accent }}05
">
<div class="box" style="
        width: 625px;
        max-width: 100%;
        margin: auto;
        color: {{ font_color_on_box }};
        background-color: {{ color_background  }};
        border-radius: {{ box_radius  }};
        box-shadow: {{ box_shadow }};
        border: {{ box_border }};
        --accent: {{ color_accent }};
        ">
    <div style="
        padding: 30px 35px 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    ">
        <a href="" target="_blank"
           style="
           display:inline-flex;
           align-items:center;
           text-decoration: none;
           color:inherit
       ">
            <img src="" alt="" style="max-height: 26px; width: auto;">
            <span class="name" style="font-weight: 600; padding-left: 6px;"></span>
        </a>
    </div>
    <div class="mail-body" style="
        padding: 10px 35px 20px;
    ">
        {{ content | raw }}
    </div>
</div>
<div class="mail-footer" style="
    padding: 25px 35px;
    font-size: 14px;
    text-align: center;
    color: {{ font_color_on_background }};
">
    {{ address }}

    <div>
        <a href="" target="_blank" style="color: inherit;"></a>
    </div>
</div>
</body>
'
            ]
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();

        $this->assertIsString($json['html']);
        $this->assertStringContainsString('--accent: #5A8387;', $json['html']);
        $this->assertStringContainsString('<html lang="en">', $json['html']);
    }

    public function test_render_with_unsaved_theme_variables(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi($newsletter, 'POST', '/templates/render', [
            'template' => '--accent: {{ color_accent }}; {{ font_size }}; {{ box_border }}',
            'theme' => 'hyvor-ish',
            'theme_variables' => [
                'color_accent' => '#123456',
                'font_size' => 18,
                'box_border_width' => 2,
                'box_border_color' => 'not-a-color',
                'unknown' => 'x',
            ],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('--accent: #123456; 18px; 2px solid #e9ecef', $this->getJson()['html']);
    }

    public function test_themes(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi($newsletter, 'GET', '/templates/themes');

        $this->assertSame(200, $response->getStatusCode());
        $themes = $this->getJson()['themes'];
        $this->assertIsArray($themes);
        /** @var list<array{slug: string, template: string, variables: list<array{name: string}>}> $themes */
        $this->assertCount(16, $themes);
        $this->assertSame('hyvor-ish', $themes[0]['slug']);
        $this->assertStringContainsString('<html', $themes[0]['template']);
        $this->assertSame('color_accent', $themes[0]['variables'][0]['name']);
    }

    public function test_ai_edit(): void
    {
        $editor = $this->createMock(AiTemplateEditor::class);
        $editor->method('isConfigured')->willReturn(true);
        $editor->expects($this->once())->method('edit')
            ->with('make it red', '<p>x</p>', 'hyvor-ish', ['color_accent' => '#111111'])
            ->willReturn(new AiEditResult('Done', '<p>y</p>', ['color_accent' => '#ff0000']));
        $this->container->set(AiTemplateEditor::class, $editor);

        $response = $this->consoleApi(NewsletterFactory::createOne(), 'POST', '/templates/ai', [
            'message' => 'make it red',
            'template' => '<p>x</p>',
            'theme' => 'hyvor-ish',
            'theme_variables' => ['color_accent' => '#111111'],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            ['message' => 'Done', 'template' => '<p>y</p>', 'theme_variables' => ['color_accent' => '#ff0000']],
            $this->getJson(),
        );
    }

    public function test_ai_edit_not_configured(): void
    {
        $editor = $this->createMock(AiTemplateEditor::class);
        $editor->method('isConfigured')->willReturn(false);
        $this->container->set(AiTemplateEditor::class, $editor);

        $response = $this->consoleApi(NewsletterFactory::createOne(), 'POST', '/templates/ai', [
            'message' => 'hi', 'template' => '<p>x</p>', 'theme' => 'hyvor-ish',
        ]);

        $this->assertSame(422, $response->getStatusCode());
    }
}
