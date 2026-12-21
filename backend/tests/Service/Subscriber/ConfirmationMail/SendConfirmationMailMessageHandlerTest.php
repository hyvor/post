<?php

namespace App\Tests\Service\Subscriber\ConfirmationMail;

use App\Entity\Subscriber;
use App\Entity\Type\SubscriberStatus;
use App\Service\Subscriber\ConfirmationMail\SendConfirmationMailMessage;
use App\Service\Subscriber\ConfirmationMail\SendConfirmationMailMessageHandler;
use App\Tests\Case\KernelTestCase;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use Hyvor\Internal\Util\Crypt\Encryption;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

#[CoversClass(SendConfirmationMailMessageHandler::class)]
#[CoversClass(SendConfirmationMailMessage::class)]
class SendConfirmationMailMessageHandlerTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function test_send_confirmation_email_for_pending_subscriber(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-11-11 10:00:00'));

        $newsletter = NewsletterFactory::createOne([
            'name' => 'My Test Newsletter',
        ]);

        $list = NewsletterListFactory::createOne([
            'newsletter' => $newsletter,
        ]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'lists' => [$list],
            'email' => 'subscriber@example.com',
            'status' => SubscriberStatus::PENDING,
        ]);

        $sendingProfile = SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'from_email' => 'thibault@hvrpst.com',
            'is_default' => true,
            'is_system' => true,
        ]);

        $callback = function ($method, $url, $options) use ($subscriber, $newsletter): JsonMockResponse {
            $this->assertSame('POST', $method);
            $this->assertStringStartsWith('https://relay.hyvor.com/api/console/', $url);
            $this->assertContains('Content-Type: application/json', $options['headers']);
            $this->assertContains('Authorization: Bearer test-relay-key', $options['headers']);

            $body = json_decode($options['body'], true);
            $this->assertIsArray($body);
            $this->assertSame('Confirm your subscription to ' . $newsletter->getName(), $body['subject']);
            $this->assertIsArray($body['to']);
            $this->assertSame($subscriber->getEmail(), $body['to']['email']);

            return new JsonMockResponse();
        };

        $this->mockRelayClient($callback);

        $message = new SendConfirmationMailMessage($subscriber->getId());
        $this->getMessageBus()->dispatch($message);

        $transport = $this->transport('async');
        $transport->throwExceptions()->process();

        $subscriberRepository = $this->em->getRepository(Subscriber::class);
        $subscriberDB = $subscriberRepository->find($subscriber->getId());
        $this->assertInstanceOf(Subscriber::class, $subscriberDB);
        $this->assertSame(SubscriberStatus::PENDING, $subscriberDB->getStatus());
    }

    public function test_sends_confirmation_with_list_ids_to_subscribed_subscriber(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'lists' => [$list1],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'is_default' => true,
            'is_system' => true,
        ]);

        $token = null;
        $this->mockRelayClient(function ($method, $url, $options) use (&$token): JsonMockResponse {
            $body = json_decode($options['body'], true);
            $this->assertIsArray($body);
            $this->assertIsString($body['body_html']);
            if (preg_match('/confirm\?token=([^"&\s]+)/', $body['body_html'], $matches)) {
                $token = html_entity_decode($matches[1]);
            }
            return new JsonMockResponse();
        });

        $this->getMessageBus()->dispatch(new SendConfirmationMailMessage($subscriber->getId(), [$list2->getId()]));
        $this->transport('async')->throwExceptions()->process();

        $this->assertIsString($token);
        $encryption = $this->getContainer()->get(Encryption::class);
        $this->assertInstanceOf(Encryption::class, $encryption);
        $data = $encryption->decrypt($token);
        $this->assertIsArray($data);
        $this->assertSame($subscriber->getId(), $data['subscriber_id']);
        $this->assertSame([$list2->getId()], $data['list_ids']);
    }

    public function test_does_not_send_to_subscribed_subscriber_without_list_ids(): void
    {
        $subscriber = SubscriberFactory::createOne([
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);

        $this->mockRelayClient(function (): JsonMockResponse {
            $this->fail('No email should be sent');
        });

        $this->getMessageBus()->dispatch(new SendConfirmationMailMessage($subscriber->getId()));
        $this->transport('async')->throwExceptions()->process();

        $this->addToAssertionCount(1);
    }
}
