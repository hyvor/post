<?php

namespace App\Tests\Api\Console\Domain;

use App\Api\Console\Controller\Org\DomainsController;
use App\Entity\Domain;
use App\Entity\Issue;
use App\Entity\SendingProfile;
use App\Entity\Type\IssueStatus;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Service\Domain\DomainService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\DomainFactory;
use App\Tests\Factory\NewsletterFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[CoversClass(DomainsController::class)]
#[CoversClass(DomainService::class)]
class DeleteDomainTest extends WebTestCase
{
    private function mockDeleteDomainEntity(): void
    {
        $response = new JsonMockResponse();
        $this->container->set(HttpClientInterface::class, new MockHttpClient($response));
    }

    public function testDeleteDomain(): void
    {
        $this->mockDeleteDomainEntity();
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);

        $domain = DomainFactory::createOne(
            [
                'domain' => 'hyvor.com',
                'organization_id' => 1,
            ],
        );

        $domain_id = $domain->getId();

        $response = $this->consoleApi(
            $newsletter,
            'DELETE',
            '/domains/' . $domain->getId(),
            useSession: true,
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->getJson();

        $repository = $this->em->getRepository(Domain::class);
        $find = $repository->find($domain_id);
        $this->assertNull($find);
    }

    public function testDeleteDomainDeletesSendingProfiles(): void
    {
        $this->mockDeleteDomainEntity();
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        $domain = DomainFactory::createOne(['domain' => 'hyvor.com', 'organization_id' => 1]);

        $system = SendingProfileFactory::createOne(['newsletter' => $newsletter, 'is_system' => true]);
        $profile = SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'domain' => $domain,
            'is_default' => true,
        ]);
        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'sending_profile' => $profile,
            'status' => IssueStatus::DRAFT,
        ]);
        $sentIssue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'sending_profile' => $profile,
            'status' => IssueStatus::SENT,
            'sending_profile_snapshot' => [
                'from_email' => 'me@hyvor.com',
                'from_name' => null,
                'reply_to_email' => null,
                'brand_name' => null,
                'brand_logo' => null,
                'brand_url' => null,
            ],
        ]);
        $profileId = $profile->getId();

        $response = $this->consoleApi($newsletter, 'DELETE', '/domains/' . $domain->getId(), useSession: true);
        $this->assertSame(200, $response->getStatusCode());

        $this->em->clear();
        $this->assertNull($this->em->getRepository(SendingProfile::class)->find($profileId));

        // the draft falls back to the new default (system) profile
        $issue = $this->em->getRepository(Issue::class)->find($issue->getId());
        $this->assertNotNull($issue);
        $this->assertSame($system->getId(), $issue->getSendingProfile()?->getId());

        // the sent issue keeps its snapshot
        $sentIssue = $this->em->getRepository(Issue::class)->find($sentIssue->getId());
        $this->assertNotNull($sentIssue);
        $this->assertNull($sentIssue->getSendingProfile());
        $this->assertSame('me@hyvor.com', $sentIssue->getSendingProfileSnapshot()['from_email'] ?? null);

        // the system profile becomes the default
        $systemDb = $this->em->getRepository(SendingProfile::class)->find($system->getId());
        $this->assertNotNull($systemDb);
        $this->assertTrue($systemDb->getIsDefault());
    }

    public function testDeleteDomainNotFound(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);

        $response = $this->consoleApi(
            $newsletter,
            'DELETE',
            '/domains/123456789',
            useSession: true,

        );

        $this->assertSame(400, $response->getStatusCode());

        $json = $this->getJson();
        $this->assertSame('Domain not found', $json['message']);
    }

    public function test_user_can_only_delete_their_domains(): void
    {
        $this->mockDeleteDomainEntity();
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);

        $domain = DomainFactory::createOne(
            [
                'domain' => 'hyvor.com',
                'organization_id' => 2,
            ],
        );

        $response = $this->consoleApi(
            $newsletter,
            'DELETE',
            '/domains/' . $domain->getId(),
            useSession: true,

        );

        $this->assertSame(400, $response->getStatusCode());

        $json = $this->getJson();
        $this->assertSame('Your current organization does not own this domain', $json['message']);
    }
}
