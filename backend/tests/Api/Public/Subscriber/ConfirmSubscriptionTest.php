<?php

namespace App\Tests\Api\Public\Subscriber;

use App\Api\Public\Controller\Subscriber\SubscriberController;
use App\Entity\SubscriberListRemoval;
use App\Entity\Type\ListRemovalReason;
use App\Entity\Type\SubscriberStatus;
use App\Service\Subscriber\SubscriberService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\SubscriberFactory;
use App\Tests\Factory\SubscriberListRemovalFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

use function Zenstruck\Foundry\Persistence\refresh;

#[CoversClass(SubscriberController::class)]
#[CoversClass(SubscriberService::class)]
class ConfirmSubscriptionTest extends WebTestCase
{
    use ClockSensitiveTrait;

    public function test_confirm_subscription(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::PENDING
        ]);

        $data = [
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => new \DateTimeImmutable()->add(new \DateInterval('P1D'))->format('Y-m-d H:i:s'),
        ];

        $token = $this->encryption->encrypt($data);

        $response = $this->publicApi(
            'GET',
            '/subscriber/confirm?token=' . $token,
        );
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(SubscriberStatus::SUBSCRIBED, $subscriber->getStatus());
        $this->assertNotNull($subscriber->getSubscribedAt());
        $this->assertNotNull($subscriber->getOptInAt());
    }

    public function test_confirm_subscription_with_invalid_token(): void
    {
        $data = [
            'subscriber_id' => 12,
        ];

        $token = $this->encryption->encrypt($data);

        $response = $this->publicApi(
            'GET',
            '/subscriber/confirm?token=' . $token,
        );

        $this->assertSame(400, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Invalid confirmation token.', $json['message']);
    }

    public function test_invalid_token(): void
    {
        $response = $this->publicApi(
            'GET',
            '/subscriber/confirm?token=test',
        );

        $this->assertSame(400, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Invalid confirmation token.', $json['message']);
    }

    public function test_confirm_subscription_with_expired_token(): void
    {
        $date = new \DateTimeImmutable('2025-10-09 00:00:00');
        static::mockTime($date);

        $newsletter = NewsletterFactory::createOne();
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
        ]);

        $data = [
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => $date->sub(new \DateInterval('P1D'))->format('Y-m-d H:i:s'),
        ];

        $token = $this->encryption->encrypt($data);

        $response = $this->publicApi(
            'GET',
            '/subscriber/confirm?token=' . $token,
        );

        $this->assertSame(400, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('The confirmation link has expired. Please request a new confirmation link.', $json['message']);
    }

    public function test_confirm_subscription_with_invalid_subscriber_id(): void
    {
        $data = [
            'subscriber_id' => 9999, // Assuming this ID does not exist
            'expires_at' => (new \DateTimeImmutable())->add(new \DateInterval('P1D'))->format('Y-m-d H:i:s'),
        ];

        $token = $this->encryption->encrypt($data);

        $response = $this->publicApi(
            'GET',
            '/subscriber/confirm?token=' . $token,
        );

        $this->assertSame(400, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Subscriber not found.', $json['message']);
    }

    public function test_confirm_adds_lists_from_token_and_clears_removals(): void
    {
        $subscribedAt = new \DateTimeImmutable('2025-01-01 00:00:00');
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list3 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'lists' => [$list1],
            'status' => SubscriberStatus::SUBSCRIBED,
            'subscribed_at' => $subscribedAt,
        ]);
        SubscriberListRemovalFactory::createOne([
            'list' => $list2,
            'subscriber' => $subscriber,
            'reason' => ListRemovalReason::UNSUBSCRIBE,
        ]);

        $response = $this->publicApi('GET', '/subscriber/confirm?token=' . $this->token([
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => $this->expiresAt(),
            'list_ids' => [$list1->getId(), $list2->getId()],
        ]));

        $this->assertSame(200, $response->getStatusCode());

        refresh($subscriber);
        $this->assertSame(SubscriberStatus::SUBSCRIBED, $subscriber->getStatus());
        // already subscribed: the original subscription date is kept
        $this->assertSame($subscribedAt->getTimestamp(), $subscriber->getSubscribedAt()?->getTimestamp());
        $this->assertNotNull($subscriber->getOptInAt());
        $this->assertEqualsCanonicalizing(
            [$list1->getId(), $list2->getId()],
            $subscriber->getLists()->map(fn($list) => $list->getId())->toArray(),
        );
        $this->assertNotContains($list3->getId(), $subscriber->getLists()->map(fn($list) => $list->getId())->toArray());
        $this->assertCount(
            0,
            $this->em->getRepository(SubscriberListRemoval::class)->findBy(['subscriber' => $subscriber->getId()]),
        );
    }

    public function test_confirm_pending_subscriber_with_lists_from_token(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'lists' => [$list1],
            'status' => SubscriberStatus::PENDING,
            'subscribed_at' => null,
        ]);

        $response = $this->publicApi('GET', '/subscriber/confirm?token=' . $this->token([
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => $this->expiresAt(),
            'list_ids' => [$list2->getId()],
        ]));

        $this->assertSame(200, $response->getStatusCode());

        refresh($subscriber);
        $this->assertSame(SubscriberStatus::SUBSCRIBED, $subscriber->getStatus());
        $this->assertNotNull($subscriber->getSubscribedAt());
        $this->assertEqualsCanonicalizing(
            [$list1->getId(), $list2->getId()],
            $subscriber->getLists()->map(fn($list) => $list->getId())->toArray(),
        );
    }

    public function test_confirm_ignores_deleted_lists_and_lists_of_other_newsletters(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $deletedList = NewsletterListFactory::createOne([
            'newsletter' => $newsletter,
            'deleted_at' => new \DateTimeImmutable(),
        ]);
        $otherList = NewsletterListFactory::createOne(['newsletter' => NewsletterFactory::createOne()]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'lists' => [],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);

        $response = $this->publicApi('GET', '/subscriber/confirm?token=' . $this->token([
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => $this->expiresAt(),
            'list_ids' => [$list->getId(), $deletedList->getId(), $otherList->getId()],
        ]));

        $this->assertSame(200, $response->getStatusCode());

        refresh($subscriber);
        $this->assertSame(
            [$list->getId()],
            array_values($subscriber->getLists()->map(fn($list) => $list->getId())->toArray()),
        );
    }

    public function test_confirm_with_invalid_list_ids_in_token(): void
    {
        $subscriber = SubscriberFactory::createOne();

        $response = $this->publicApi('GET', '/subscriber/confirm?token=' . $this->token([
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => $this->expiresAt(),
            'list_ids' => ['1'],
        ]));

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('Invalid confirmation token.', $this->getJson()['message']);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function token(array $data): string
    {
        return $this->encryption->encrypt($data);
    }

    private function expiresAt(): string
    {
        return new \DateTimeImmutable()->add(new \DateInterval('P1D'))->format('Y-m-d H:i:s');
    }
}
