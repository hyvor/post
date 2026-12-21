<?php

namespace App\Tests\Api\Public\Form;

use App\Api\Public\Controller\Form\FormController;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\NewsletterFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(FormController::class)]
class FormRenderTest extends WebTestCase
{
    public function test_render_form(): void
    {
        $newsletter = NewsletterFactory::createOne(['subdomain' => 'my-newsletter']);

        $response = $this->publicApi('GET', "/form/render?id={$newsletter->getId()}");

        $this->assertSame(200, $response->getStatusCode());
        $content = $response->getContent();
        $this->assertNotFalse($content);
        $this->assertStringContainsString(
            '<hyvor-post-form newsletter="my-newsletter" instance="https://post.hyvor.com"></hyvor-post-form>',
            $content
        );
        $this->assertStringContainsString(
            '<script type="module" src="https://post.hyvor.com/form/form.js"></script>',
            $content
        );
    }

    public function test_ignores_instance_parameter(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $payload = urlencode('"><script>alert(1)</script>');
        $response = $this->publicApi(
            'GET',
            "/form/render?id={$newsletter->getId()}&instance=https://evil.example{$payload}",
        );

        $this->assertSame(200, $response->getStatusCode());
        $content = $response->getContent();
        $this->assertNotFalse($content);
        $this->assertStringNotContainsString('evil.example', $content);
        $this->assertStringNotContainsString('alert(1)', $content);
        $this->assertStringContainsString('instance="https://post.hyvor.com"', $content);
    }

    public function test_escapes_attributes(): void
    {
        $newsletter = NewsletterFactory::createOne([
            'subdomain' => 'x" onmouseover="alert(1)"><script>alert(2)</script>',
        ]);

        $response = $this->publicApi('GET', "/form/render?id={$newsletter->getId()}");

        $this->assertSame(200, $response->getStatusCode());
        $content = $response->getContent();
        $this->assertNotFalse($content);
        $this->assertStringNotContainsString('<script>alert(2)', $content);
        $this->assertStringNotContainsString('" onmouseover=', $content);
        $this->assertStringContainsString(
            'newsletter="x&quot; onmouseover=&quot;alert(1)&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;"',
            $content
        );
    }

    public function test_newsletter_not_found(): void
    {
        $response = $this->publicApi('GET', '/form/render?id=999999');

        $this->assertSame(422, $response->getStatusCode());
    }
}
