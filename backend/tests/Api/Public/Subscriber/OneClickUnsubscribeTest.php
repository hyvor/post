<?php

namespace App\Tests\Api\Public\Subscriber;

use App\Api\Public\Controller\Subscriber\SubscriberController;
use App\Entity\SubscriberListRemoval;
use App\Entity\Type\IssueStatus;
use App\Entity\Type\ListRemovalReason;
use App\Entity\Type\SubscriberStatus;
use App\Service\Issue\EmailSenderService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\SendFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

#[CoversClass(SubscriberController::class)]
#[CoversClass(EmailSenderService::class)]
class OneClickUnsubscribeTest extends WebTestCase
{
    /**
     * RFC 8058: the mailbox provider takes the URL from the List-Unsubscribe header
     * and sends a POST request with a `List-Unsubscribe=One-Click` form body.
     */
    public function test_one_click_unsubscribe_from_email_header(): void
    {
        $newsletter = NewsletterFactory::createOne();
        SendingProfileFactory::findOrCreate([
            'newsletter' => $newsletter,
            'is_system' => true,
        ]);
        $lists = NewsletterListFactory::createMany(2, ['newsletter' => $newsletter]);
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'lists' => $lists,
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'listIds' => [$lists[0]->getId(), $lists[1]->getId()],
            'status' => IssueStatus::SENDING,
        ]);
        $send = SendFactory::createOne([
            'issue' => $issue,
            'newsletter' => $newsletter,
            'subscriber' => $subscriber,
        ]);

        // 1. send the email and capture its headers
        $emailHeaders = null;
        $this->mockRelayClient(function ($method, $url, $options) use (&$emailHeaders): JsonMockResponse {
            $body = json_decode($options['body'], true);
            $this->assertIsArray($body);
            $emailHeaders = $body['headers'];
            return new JsonMockResponse();
        });

        $emailSender = $this->container->get(EmailSenderService::class);
        $this->assertInstanceOf(EmailSenderService::class, $emailSender);
        $emailSender->send($issue, $send);

        $this->assertIsArray($emailHeaders);
        $this->assertSame('List-Unsubscribe=One-Click', $emailHeaders['List-Unsubscribe-Post']);
        $this->assertIsString($emailHeaders['List-Unsubscribe']);
        $this->assertMatchesRegularExpression('/^<(https:\/\/[^>]+)>$/', $emailHeaders['List-Unsubscribe']);
        $unsubscribeUrl = substr($emailHeaders['List-Unsubscribe'], 1, -1);

        // 2. POST to the URL like a mailbox provider would
        $this->client->request(
            'POST',
            $unsubscribeUrl,
            parameters: ['List-Unsubscribe' => 'One-Click'],
            server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'],
        );

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());

        // 3. subscriber is unsubscribed from all lists, and it is recorded on the send
        $this->assertCount(0, $subscriber->getLists());
        $this->assertNotNull($send->getUnsubscribeAt());

        $listRemovals = $this->em->getRepository(SubscriberListRemoval::class)->findBy([
            'subscriber' => $subscriber,
        ]);
        $this->assertCount(2, $listRemovals);
        foreach ($listRemovals as $listRemoval) {
            $this->assertSame(ListRemovalReason::UNSUBSCRIBE, $listRemoval->getReason());
        }
    }

    public function test_one_click_unsubscribe_is_idempotent(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $subscriber = SubscriberFactory::createOne(['newsletter' => $newsletter, 'lists' => [$list]]);
        $send = SendFactory::createOne([
            'newsletter' => $newsletter,
            'subscriber' => $subscriber,
        ]);

        $token = $this->encryption->encrypt($send->getId());

        $this->postOneClick($token);
        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $unsubscribeAt = $send->getUnsubscribeAt();
        $this->assertNotNull($unsubscribeAt);

        $this->postOneClick($token);
        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $this->assertCount(0, $subscriber->getLists());
        $this->assertEquals($unsubscribeAt, $send->getUnsubscribeAt());
    }

    public function test_one_click_unsubscribe_with_invalid_token(): void
    {
        $this->postOneClick('invalidtoken');
        $this->assertApiFailed(400, 'Invalid unsubscribe token.');
    }

    public function test_one_click_unsubscribe_without_token(): void
    {
        $this->postOneClick(null);
        $this->assertApiFailed(400, 'Invalid unsubscribe token.');
    }

    public function test_one_click_unsubscribe_with_nonexistent_send(): void
    {
        $this->postOneClick($this->encryption->encrypt(99999));
        $this->assertApiFailed(400, 'Newsletter send not found.');
    }

    public function test_one_click_unsubscribe_with_test_email_token(): void
    {
        // test emails have no send, so the token encrypts null
        $this->postOneClick($this->encryption->encrypt(null));
        $this->assertApiFailed(400, 'Invalid unsubscribe token.');
    }

    private function postOneClick(?string $token): void
    {
        $this->client->request(
            'POST',
            '/api/public/subscriber/unsubscribe' . ($token !== null ? '?token=' . urlencode($token) : ''),
            parameters: ['List-Unsubscribe' => 'One-Click'],
            server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'],
        );
    }
}
