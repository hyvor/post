<?php

namespace App\Tests\Api\Console\SendingProfile;

use App\Api\Console\Controller\SendingProfilesController;
use App\Entity\SendingProfile;
use App\Entity\Type\RelayDomainStatus;
use App\Service\SendingProfile\SendingProfileService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\DomainFactory;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendingProfileFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SendingProfilesController::class)]
#[CoversClass(SendingProfileService::class)]
class SendingProfileLimitAndDomainTest extends WebTestCase
{
    /**
     * @param array<string, mixed> $extra
     * @return array<string, mixed>
     */
    private function payload(string $email, array $extra = []): array
    {
        return array_merge([
            'from_email' => $email,
            'from_name' => null,
            'reply_to_email' => null,
            'brand_name' => null,
            'brand_logo' => null,
            'brand_url' => null,
        ], $extra);
    }

    public function test_limit_is_enforced(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        DomainFactory::createOne(['domain' => 'hyvor.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'organization_id' => 1]);

        // + the system profile that consoleApi() creates = 100
        SendingProfileFactory::createMany(SendingProfileService::MAX_SENDING_PROFILES - 1, ['newsletter' => $newsletter]);

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', $this->payload('a@hyvor.com'));
        $this->assertApiFailed(400, 'You can have at most 100 sending profiles.');
        $this->assertSame(
            SendingProfileService::MAX_SENDING_PROFILES,
            $this->em->getRepository(SendingProfile::class)->count(['newsletter' => $newsletter->getId()]),
        );
    }

    public function test_saves_domain_id(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        $domain = DomainFactory::createOne(['domain' => 'hyvor.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'organization_id' => 1]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/sending-profiles',
            $this->payload('a@hyvor.com', ['domain_id' => $domain->getId()]),
        );
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($domain->getId(), $this->getJson()['domain_id']);
    }

    public function test_domain_id_of_another_org_or_mismatch_fails(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        $other = DomainFactory::createOne(['domain' => 'other.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'organization_id' => 2]);
        $mine = DomainFactory::createOne(['domain' => 'hyvor.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'organization_id' => 1]);

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', $this->payload('a@other.com', ['domain_id' => $other->getId()]));
        $this->assertApiFailed(400, 'Domain not found');

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', $this->payload('a@other.com', ['domain_id' => $mine->getId()]));
        $this->assertApiFailed(400, 'The email does not belong to the given domain');
    }

    public function test_update_domain_id(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        $a = DomainFactory::createOne(['domain' => 'a.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'organization_id' => 1]);
        $b = DomainFactory::createOne(['domain' => 'b.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'organization_id' => 1]);
        $profile = SendingProfileFactory::createOne(['newsletter' => $newsletter, 'domain' => $a, 'from_email' => 'x@a.com']);

        $this->consoleApi($newsletter, 'PATCH', '/sending-profiles/' . $profile->getId(), [
            'from_email' => 'x@b.com',
            'domain_id' => $b->getId(),
        ]);
        $json = $this->getJson();
        $this->assertSame('x@b.com', $json['from_email']);
        $this->assertSame($b->getId(), $json['domain_id']);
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

    public function test_preview_issue(): void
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

    public function test_preview_issue_of_another_newsletter_is_404(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $other = NewsletterFactory::createOne();
        $profile = SendingProfileFactory::createOne(['newsletter' => $other, 'is_system' => true]);
        $issue = IssueFactory::createOne(['newsletter' => $other, 'sending_profile' => $profile]);

        $response = $this->consoleApi($newsletter, 'POST', '/templates/render', ['issue_id' => $issue->getId()]);
        $this->assertSame(404, $response->getStatusCode());
    }
}
