<?php

namespace App\Tests\Api\Console\SendingProfile;

use App\Api\Console\Controller\SendingProfilesController;
use App\Api\Console\Object\SendingProfileObject;
use App\Entity\SendingProfile;
use App\Entity\Type\RelayDomainStatus;
use App\Service\SendingProfile\SendingProfileService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\DomainFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendingProfileFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(SendingProfilesController::class)]
#[CoversClass(SendingProfileObject::class)]
#[CoversClass(SendingProfileService::class)]
class CreateSendingProfileTest extends WebTestCase
{
    public function test_create_sending_profile(): void
    {
        $newsletter = NewsletterFactory::createOne();

        DomainFactory::createOne([
                'domain' => 'hyvor.com',
                'relay_status' => RelayDomainStatus::ACTIVE,
                'user_id' => 1,
                'organization_id' => $newsletter->getOrganizationId(),
            ],
        );

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/sending-profiles',
            [
                'from_email' => 'thibault@hyvor.com',
                'from_name' => null,
                'reply_to_email' => null,
                'brand_name' => null,
                'brand_logo' => null,
                'brand_url' => null,
            ],
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();

        $this->assertSame('thibault@hyvor.com', $json['from_email']);
        $this->assertSame(false, $json['is_default']);

        $sendingProfile = $this->em->getRepository(SendingProfile::class)->findOneBy(['id' => $json['id']]);
        $this->assertInstanceOf(SendingProfile::class, $sendingProfile);
        $this->assertSame('thibault@hyvor.com', $sendingProfile->getFromEmail());
        $this->assertNull($sendingProfile->getFromName());
        $this->assertSame(false, $sendingProfile->getIsDefault());
    }

    public function test_it_does_not_make_it_default_when_there_is_already_one(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $domain = DomainFactory::createOne([
                'domain' => 'hyvor.com',
                'relay_status' => RelayDomainStatus::ACTIVE,
                'user_id' => 1,
                'organization_id' => $newsletter->getOrganizationId(),
            ],
        );

        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'domain' => $domain,
        ]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/sending-profiles',
            [
                'from_email' => 'thibault@hyvor.com',
                'from_name' => null,
                'reply_to_email' => null,
                'brand_name' => null,
                'brand_logo' => null,
                'brand_url' => null,
            ],
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame(false, $json['is_default']);

        $sendingEmail = $this->em->getRepository(SendingProfile::class)->findOneBy(['id' => $json['id']]);
        $this->assertInstanceOf(SendingProfile::class, $sendingEmail);
        $this->assertSame(false, $sendingEmail->getIsDefault());
    }

    public function test_create_sending_profile_domain_not_found(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/sending-profiles',
            [
                'from_email' => 'thibault@nonexistent.com',
                'from_name' => null,
                'reply_to_email' => null,
                'brand_name' => null,
                'brand_logo' => null,
                'brand_url' => null,
            ],
        );
        $this->assertSame(400, $response->getStatusCode());
        $json = $this->getJson();

        $this->assertSame('Domain not found', $json['message']);
    }

    public function test_create_sending_profile_domain_not_verified(): void
    {
        $newsletter = NewsletterFactory::createOne();
        DomainFactory::createOne([
            'domain' => 'hyvor.com',
            'relay_status' => RelayDomainStatus::PENDING,
            'user_id' => 1,
            'organization_id' => $newsletter->getOrganizationId(),
        ]);
        $response = $this->consoleApi(
            $newsletter,
            'POST',
            '/sending-profiles',
            [
                'from_email' => 'thibault@hyvor.com',
                'from_name' => null,
                'reply_to_email' => null,
                'brand_name' => null,
                'brand_logo' => null,
                'brand_url' => null,
            ],
        );
        $this->assertSame(400, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Domain is not verified', $json['message']);
    }

    public function test_limit_is_enforced(): void
    {
        $newsletter = NewsletterFactory::createOne();
        DomainFactory::createOne(['domain' => 'hyvor.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'user_id' => 1, 'organization_id' => $newsletter->getOrganizationId()]);

        // + the system profile that consoleApi() creates = 100
        SendingProfileFactory::createMany(SendingProfileService::MAX_SENDING_PROFILES - 1, ['newsletter' => $newsletter]);

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', [
            'from_email' => 'a@hyvor.com',
            'from_name' => null,
            'reply_to_email' => null,
            'brand_name' => null,
            'brand_logo' => null,
            'brand_url' => null,
        ]);
        $this->assertApiFailed(400, 'You can have at most 100 sending profiles.');
    }

    public function test_saves_the_domain(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $domain = DomainFactory::createOne(['domain' => 'hyvor.com', 'relay_status' => RelayDomainStatus::ACTIVE, 'user_id' => 1, 'organization_id' => $newsletter->getOrganizationId()]);

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', [
            'from_email' => 'a@hyvor.com',
            'from_name' => null,
            'reply_to_email' => null,
            'brand_name' => null,
            'brand_logo' => null,
            'brand_url' => null,
        ]);
        $this->assertSame($domain->getId(), $this->getJson()['domain_id']);
    }

    public function test_cannot_use_a_domain_of_another_organization(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        DomainFactory::createOne([
            'domain' => 'hyvor.com',
            'relay_status' => RelayDomainStatus::ACTIVE,
            'organization_id' => 2,
        ]);

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', [
            'from_email' => 'thibault@hyvor.com',
            'from_name' => null,
            'reply_to_email' => null,
            'brand_name' => null,
            'brand_logo' => null,
            'brand_url' => null,
        ]);
        $this->assertApiFailed(400, 'Domain not found');

        $this->assertCount(
            0,
            $this->em->getRepository(SendingProfile::class)->findBy(['from_email' => 'thibault@hyvor.com'])
        );
    }

    public function test_cannot_use_a_domain_without_an_organization(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        DomainFactory::createOne([
            'domain' => 'hyvor.com',
            'relay_status' => RelayDomainStatus::ACTIVE,
            'organization_id' => null,
        ]);

        $this->consoleApi($newsletter, 'POST', '/sending-profiles', [
            'from_email' => 'thibault@hyvor.com',
            'from_name' => null,
            'reply_to_email' => null,
            'brand_name' => null,
            'brand_logo' => null,
            'brand_url' => null,
        ]);
        $this->assertApiFailed(400, 'Domain not found');
    }
}
