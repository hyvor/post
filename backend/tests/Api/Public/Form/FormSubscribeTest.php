<?php

namespace App\Tests\Api\Public\Form;

use App\Api\Public\Controller\Form\FormController;
use App\Entity\Subscriber;
use App\Entity\SubscriberListRemoval;
use App\Entity\Type\ListRemovalReason;
use App\Entity\Type\SubscriberSource;
use App\Entity\Type\SubscriberStatus;
use App\Service\Ip\IpService;
use App\Service\NewsletterList\NewsletterListService;
use App\Service\Subscriber\ConfirmationMail\SendConfirmationMailMessage;
use App\Service\Subscriber\SubscriberService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use App\Tests\Factory\SubscriberListRemovalFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

use function Zenstruck\Foundry\Persistence\refresh;

#[CoversClass(FormController::class)]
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
            $this->getSubscriberListIds('names@hyvor.com'),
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
            $this->getSubscriberListIds('all@hyvor.com'),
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
        $this->assertSame([$list->getId()], $this->getSubscriberListIds('supun@hyvor.com'));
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
        $this->assertSame([], $this->getJson());

        $subscriber = $this->getSubscriber('supun@hyvor.com');
        $this->assertSame([
            $list1->getId(),
            $list2->getId(),
        ], $this->getSubscriberListIds('supun@hyvor.com'));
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

        $subscriber = $this->getSubscriber('supun@hyvor.com');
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

        $subscriber = $this->getSubscriber('supun@hyvor.com');
        $this->assertSame('8.8.8.8', $subscriber->getSubscribeIp());
    }

    public function test_existing_subscriber_lists_are_not_changed_without_confirmation(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'supun@hyvor.com',
            'lists' => [$list1],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [$list1->getId(), $list2->getId()],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);

        refresh($subscriber);
        $this->assertSame(SubscriberStatus::SUBSCRIBED, $subscriber->getStatus());
        $this->assertSame([$list1->getId()], $this->getSubscriberListIds('supun@hyvor.com'));

        // only the new list goes into the confirmation email
        $message = $this->getConfirmationMessage();
        $this->assertSame($subscriber->getId(), $message->getSubscriberId());
        $this->assertSame([$list2->getId()], $message->getListIds());
    }

    public function test_does_not_restore_removed_lists_without_confirmation(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        // unsubscribed from all lists
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'supun@hyvor.com',
            'lists' => [],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        foreach ([$list1, $list2] as $list) {
            SubscriberListRemovalFactory::createOne([
                'list' => $list,
                'subscriber' => $subscriber,
                'reason' => ListRemovalReason::UNSUBSCRIBE,
            ]);
        }

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'supun@hyvor.com',
        ]);

        $this->assertResponseStatusCodeSame(200, $response);

        refresh($subscriber);
        $this->assertCount(0, $subscriber->getLists());
        $this->assertCount(
            2,
            $this->em->getRepository(SubscriberListRemoval::class)->findBy(['subscriber' => $subscriber->getId()]),
        );

        $message = $this->getConfirmationMessage();
        $this->assertSame($subscriber->getId(), $message->getSubscriberId());
        $this->assertEqualsCanonicalizing([$list1->getId(), $list2->getId()], $message->getListIds());
    }

    public function test_does_not_send_confirmation_when_already_on_all_requested_lists(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'supun@hyvor.com',
            'lists' => [$list],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        $updatedAt = $subscriber->getUpdatedAt();

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [$list->getId()],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);
        $this->assertSame([], $this->getJson());
        $this->transport('async')->queue()->assertNotContains(SendConfirmationMailMessage::class);

        refresh($subscriber);
        $this->assertEquals($updatedAt, $subscriber->getUpdatedAt());
    }

    public function test_resends_confirmation_to_pending_subscriber(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'supun@hyvor.com',
            'lists' => [$list],
            'status' => SubscriberStatus::PENDING,
        ]);

        $response = $this->publicApi('POST', '/form/subscribe', [
            'newsletter_subdomain' => $newsletter->getSubdomain(),
            'email' => 'supun@hyvor.com',
            'list_ids' => [$list->getId()],
        ]);

        $this->assertResponseStatusCodeSame(200, $response);

        refresh($subscriber);
        $this->assertSame(SubscriberStatus::PENDING, $subscriber->getStatus());

        $message = $this->getConfirmationMessage();
        $this->assertSame($subscriber->getId(), $message->getSubscriberId());
        $this->assertSame([], $message->getListIds());
    }

    public function test_same_response_for_new_and_existing_emails(): void
    {
        $newsletter = NewsletterFactory::createOne();
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'is_system' => true,
        ]);
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'subscribed@hyvor.com',
            'lists' => [$list1],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'pending@hyvor.com',
            'lists' => [$list1],
            'status' => SubscriberStatus::PENDING,
        ]);

        $responses = [];
        foreach (['new@hyvor.com', 'subscribed@hyvor.com', 'pending@hyvor.com'] as $email) {
            $response = $this->publicApi('POST', '/form/subscribe', [
                'newsletter_subdomain' => $newsletter->getSubdomain(),
                'email' => $email,
                'list_ids' => [$list1->getId(), $list2->getId()],
            ]);
            $this->assertSame(200, $response->getStatusCode());
            $responses[] = $response->getContent();
        }

        $this->assertSame('{}', $responses[0]);
        $this->assertSame($responses[0], $responses[1]);
        $this->assertSame($responses[0], $responses[2]);
    }

    private function getConfirmationMessage(): SendConfirmationMailMessage
    {
        $queue = $this->transport('async')->queue();
        $queue->assertContains(SendConfirmationMailMessage::class, 1);
        return $queue->messages(SendConfirmationMailMessage::class)[0];
    }

    private function getSubscriber(string $email): Subscriber
    {
        $subscriber = $this->em->getRepository(Subscriber::class)->findOneBy(['email' => $email]);
        $this->assertInstanceOf(Subscriber::class, $subscriber);
        return $subscriber;
    }

    /**
     * @return int[]
     */
    private function getSubscriberListIds(string $email): array
    {
        $subscriber = $this->getSubscriber($email);
        $this->em->refresh($subscriber);
        return array_values($subscriber->getLists()->map(fn($list) => $list->getId())->toArray());
    }
}
