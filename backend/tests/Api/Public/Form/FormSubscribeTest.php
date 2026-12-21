<?php

namespace App\Tests\Api\Public\Form;

use App\Api\Console\Object\SubscriberObject;
use App\Api\Public\Controller\Form\FormController;
use App\Entity\Subscriber;
use App\Entity\SubscriberListRemoval;
use App\Entity\Type\SubscriberSource;
use App\Entity\Type\SubscriberStatus;
use App\Service\Ip\IpService;
use App\Service\NewsletterList\NewsletterListService;
use App\Service\Subscriber\SubscriberService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

use function Zenstruck\Foundry\Persistence\refresh;

#[CoversClass(FormController::class)]
#[CoversClass(SubscriberObject::class)]
#[CoversClass(SubscriberService::class)]
#[CoversClass(NewsletterListService::class)]
#[CoversClass(IpService::class)]
class FormSubscribeTest extends WebTestCase
{
    use ClockSensitiveTrait;

    public function test_rate_limiter_is_applied(): void
    {
        $response = $this->publicApi('POST', '/form/subscribe');

        $this->assertResponseStatusCodeSame(422, $response);
        $this->assertResponseHeaderSame('X-RateLimit-Limit', '30');
        $this->assertResponseHeaderSame('X-RateLimit-Remaining', '29');
        $this->assertResponseHeaderSame('X-RateLimit-Reset', '0');
    }

    public function test_error_on_missing_newsletter(): void
    {
        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => "test",
            'email' => 'test@hyvor.com',
            'list_ids' => [1],
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();

        $this->assertSame('Newsletter not found', $json['message']);
    }

    public function test_validates_list_ids(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => NewsletterFactory::createOne()]);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'test@hyvor.com',
            'list_ids' => [$list1->getId(), $list2->getId()],
        ]);

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();

        $this->assertSame("Lists with IDs {$list2->getId()} not found", $json['message']);
    }

    public function test_subscribes_with_list_names_and_ids(): void
    {
        $this->mockRelayClient();
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter, 'name' => 'Weekly']);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter, 'name' => 'Other']);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'names@hyvor.com',
            'lists' => ['Weekly', $list2->getId()],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);
        $this->assertEqualsCanonicalizing(
            [$list1->getId(), $list2->getId()],
            $this->getJson()['list_ids'],
        );
    }

    public function test_subscribes_to_all_lists_when_lists_not_set(): void
    {
        $this->mockRelayClient();
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'all@hyvor.com',
        ]);

        $this->assertResponseStatusCodeSame(200, $response);
        $this->assertEqualsCanonicalizing(
            [$list1->getId(), $list2->getId()],
            $this->getJson()['list_ids'],
        );
    }

    public function test_errors_on_unknown_list_name(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'names@hyvor.com',
            'lists' => ['Nope'],
        ]);

        $this->assertResponseStatusCodeSame(422, $response);
        $this->assertSame('Lists with names Nope not found', $this->getJson()['message']);
    }

    public function test_subscribes_email_with_newsletter_id(): void
    {
        $newsletter = NewsletterFactory::createOne();
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'is_system' => true,
        ]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $this->mockRelayClient(fn() => new JsonMockResponse());

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_id' => $newsletter->getId(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [$list->getId()],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);
        $this->assertSame('supun@hyvor.com', $this->getJson()['email']);
    }

    public function test_subscribes_email(): void
    {
        $date = new \DateTimeImmutable('2025-04-14 00:00:00');
        static::mockTime($date);

        $newsletter = NewsletterFactory::createOne();
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'is_system' => true,
        ]);

        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $callback = function ($method, $url, $options) use ($newsletter): JsonMockResponse {
            $body = json_decode($options['body'], true);
            $this->assertIsArray($body);
            $this->assertSame("Confirm your subscription to {$newsletter->getName()}", $body['subject']);
            return new JsonMockResponse();
        };
        $this->mockRelayClient($callback);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [
                $list1->getId(),
                $list2->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);

        $json = $this->getJson();

        $this->assertIsInt($json['id']);
        $this->assertSame('supun@hyvor.com', $json['email']);
        $this->assertSame([
            $list1->getId(),
            $list2->getId(),
        ], $json['list_ids']);
        $this->assertSame(SubscriberStatus::PENDING->value, $json['status']);
        $this->assertNull($json['subscribed_at']);

        $subscriber = $this->em->getRepository(Subscriber::class)->find($json['id']);
        $this->assertNotNull($subscriber);
        $this->assertSame(SubscriberStatus::PENDING, $subscriber->getStatus());
        $this->assertNull($subscriber->getSubscribedAt()?->getTimestamp());
        $this->assertSame(SubscriberSource::FORM, $subscriber->getSource());
    }

    public function test_saves_forwarded_client_ip(): void
    {
        $newsletter = NewsletterFactory::createOne();
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'is_system' => true,
        ]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $this->mockRelayClient(fn() => new JsonMockResponse());

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_id' => $newsletter->getId(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [$list->getId()],
        ], ['X-Forwarded-For' => '9.9.9.9'], clientIp: '10.0.0.1');

        $this->assertResponseStatusCodeSame(200, $response);

        $subscriber = $this->em->getRepository(Subscriber::class)->find($this->getJson()['id']);
        $this->assertNotNull($subscriber);
        $this->assertSame('9.9.9.9', $subscriber->getSubscribeIp());
    }

    public function test_ignores_spoofed_client_ip_from_untrusted_source(): void
    {
        $newsletter = NewsletterFactory::createOne();
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'is_system' => true,
        ]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $this->mockRelayClient(fn() => new JsonMockResponse());

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_id' => $newsletter->getId(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [$list->getId()],
        ], ['CF-Connecting-IP' => '9.9.9.9', 'X-Forwarded-For' => '9.9.9.9'], clientIp: '8.8.8.8');

        $this->assertResponseStatusCodeSame(200, $response);

        $subscriber = $this->em->getRepository(Subscriber::class)->find($this->getJson()['id']);
        $this->assertNotNull($subscriber);
        $this->assertSame('8.8.8.8', $subscriber->getSubscribeIp());
    }

    public function test_updates_status_and_list_ids_on_duplicate(): void
    {
        $this->mockRelayClient();

        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $email = 'supun@hyvor.com';
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => $email,
            'lists' => [$list1],
            'status' => SubscriberStatus::PENDING,
        ]);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => $email,
            'list_ids' => [
                $list1->getId(),
                $list2->getId(),
            ],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);
        $json = $this->getJson();

        $this->assertIsInt($json['id']);
        $this->assertSame($subscriber->getId(), $json['id']);
        $this->assertSame($email, $json['email']);
        $this->assertSame([
            $list1->getId(),
            $list2->getId(),
        ], $json['list_ids']);
        $this->assertSame('pending', $json['status']);

        refresh($subscriber);
        $this->assertSame(SubscriberStatus::PENDING, $subscriber->getStatus());
        $this->assertSame([
            $list1->getId(),
            $list2->getId(),
        ], array_values($subscriber->getLists()->map(fn($list) => $list->getId())->toArray()));
    }

    public function test_merges_lists(): void
    {
        $this->mockRelayClient();

        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $email = 'supun@hyvor.com';
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => $email,
            'lists' => [$list1],
            'status' => SubscriberStatus::PENDING,
        ]);

        $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => $email,
            'list_ids' => [
                $list2->getId(),
            ],
        ]);

        $this->assertResponseIsSuccessful();

        refresh($subscriber);
        $this->assertSame([
            $list1->getId(),
            $list2->getId(),
        ], array_values($subscriber->getLists()->map(fn($list) => $list->getId())->toArray()));

        $this->assertCount(
            0,
            $this->getEm()->getRepository(SubscriberListRemoval::class)->findAll()
        );
    }
}
