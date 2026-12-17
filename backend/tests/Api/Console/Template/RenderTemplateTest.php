<?php

namespace App\Tests\Api\Console\Template;

use App\Tests\Case\WebTestCase;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\SendingProfileFactory;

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

    public function test_render_sample_with_unsaved_profile(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi($newsletter, 'POST', '/templates/render', [
            'sample_content' => 'simple',
            'sending_profile' => [
                'from_email' => 'a@hyvor.com',
                'brand_name' => 'Acme Brand',
                'brand_url' => 'https://acme.test',
            ],
        ]);
        $this->assertSame(200, $response->getStatusCode());
        $html = $this->getJson()['html'];
        $this->assertIsString($html);
        $this->assertStringContainsString('Acme Brand', $html);
        $this->assertStringContainsString('This is an example email.', $html);
    }

    public function test_render_issue(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $profile = SendingProfileFactory::createOne(['newsletter' => $newsletter, 'is_system' => true]);
        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'sending_profile' => $profile,
            'subject' => 'Hello subject',
        ]);

        $this->consoleApi($newsletter, 'POST', '/templates/render', [
            'issue_id' => $issue->getId(),
            'sending_profile' => ['brand_name' => 'Preview Brand'],
        ]);
        $html = $this->getJson()['html'];
        $this->assertIsString($html);
        $this->assertStringContainsString('Preview Brand', $html);
        $this->assertStringContainsString('Hello subject', $html);
    }

    public function test_render_issue_of_another_newsletter_is_404(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $other = NewsletterFactory::createOne();
        $profile = SendingProfileFactory::createOne(['newsletter' => $other, 'is_system' => true]);
        $issue = IssueFactory::createOne(['newsletter' => $other, 'sending_profile' => $profile]);

        $response = $this->consoleApi($newsletter, 'POST', '/templates/render', ['issue_id' => $issue->getId()]);
        $this->assertSame(404, $response->getStatusCode());
    }
}
