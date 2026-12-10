<?php

namespace App\Tests\Api\Console\Issue;

use App\Api\Console\Controller\IssuesController;
use App\Api\Console\Object\IssueObject;
use App\Entity\Issue;
use App\Entity\Send;
use App\Entity\Type\IssueStatus;
use App\Entity\Type\SendStatus;
use App\Entity\Type\SubscriberStatus;
use App\Repository\IssueRepository;
use App\Service\Issue\IssueService;
use App\Service\Issue\Message\SendIssueMessage;
use App\Service\Issue\SendService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use Hyvor\Internal\Billing\BillingFake;
use Hyvor\Internal\Billing\BillingInterface;
use Hyvor\Internal\Billing\License\PostLicense;
use Hyvor\Internal\Billing\License\Resolved\ResolvedLicense;
use Hyvor\Internal\Billing\License\Resolved\ResolvedLicenseType;
use Hyvor\Internal\InternalConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

#[CoversClass(IssuesController::class)]
#[CoversClass(IssueService::class)]
#[CoversClass(IssueRepository::class)]
#[CoversClass(Issue::class)]
#[CoversClass(IssueObject::class)]
#[CoversClass(SendService::class)]
class SendIssueTest extends WebTestCase
{
    use ClockSensitiveTrait;

    // Input validation tests
    // TODO: Refactor validation test into one
    public function testSendNonDraftIssue(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::SENT,
        ]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );
        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Issue is not a draft.', $json['message']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::SENT, $issue->getStatus());
    }

    public function testSendIssueWithoutSubject(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'subject' => null,
        ]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Subject cannot be empty.', $json['message']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
    }

    public function testSendIssueWithoutList(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'listIds' => [],
        ]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Issue must have at least one list.', $json['message']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
    }

    public function testSendIssueWithoutContent(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'list_ids' => [$list->getId()],
            'content' => null,
        ]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Content cannot be empty.', $json['message']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
    }

    public function testSendIssueWithoutSubscribers(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $list1 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        $list2 = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'list_ids' => [$list1->getId()],
            'content' => 'content',
        ]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('No subscribers to send to.', $json['message']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
    }

    public function testSendIssueUpdate(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-02-21'));

        $newsletter = NewsletterFactory::createOne([
            'organization_id' => 1,
        ]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::SUBSCRIBED,
            'lists' => [$list],
        ]);

        $sendingProfile = SendingProfileFactory::createOne([
            'from_email' => 'newsletter@hyvor.com',
            'from_name' => 'Hyvor Newsletter',
            'reply_to_email' => 'no-reply@hyvor.com',
        ]);

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'list_ids' => [$list->getId()],
            'sending_profile' => $sendingProfile,
        ]);

        $license = PostLicense::trial();
        $license->emails = 10;

        BillingFake::enableForSymfony(
            $this->container,
            [1 => new ResolvedLicense(ResolvedLicenseType::SUBSCRIPTION, $license)],
        );

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame($issue->getId(), $json['id']);
        $this->assertSame('sending', $json['status']);
        $this->assertNotNull($json['sending_at']);

        $issueRepository = $this->em->getRepository(Issue::class);
        $issue = $issueRepository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::SENDING, $issue->getStatus());
        $this->assertNotNull($issue->getSendingAt());
        $this->assertSame($sendingProfile->getId(), $issue->getSendingProfile()->getId());

        $transport = $this->transport('async');
        $transport->queue()->assertCount(1);
        $message = $transport->queue()->first()->getMessage();
        $this->assertInstanceOf(SendIssueMessage::class, $message);

        $transport->throwExceptions()->process(1);

        $sendRepository = $this->em->getRepository(Send::class);
        $send = $sendRepository->findOneBy([
            'issue' => $issue->getId(),
            'subscriber' => $subscriber->getId(),
        ]);
        $this->assertNotNull($send);
        $issueDB = $issueRepository->find($send->getIssue()->getId());
        $this->assertNotNull($issueDB);
        $this->assertInstanceOf(Issue::class, $issueDB);
        $this->assertSame($issueDB->getTotalSendable(), 1);
    }

    public function testSendIssueWithSendingDuration(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-02-21'));

        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        SubscriberFactory::createMany(2, [
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::SUBSCRIBED,
            'lists' => [$list],
        ]);
        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'list_ids' => [$list->getId()],
        ]);

        $license = PostLicense::trial();
        $license->emails = 10;
        BillingFake::enableForSymfony(
            $this->container,
            [1 => new ResolvedLicense(ResolvedLicenseType::SUBSCRIPTION, $license)],
        );

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
            ['sending_duration' => 'PT1H'],
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('PT1H', $this->getJson()['sending_duration']);

        $issueDb = $this->em->getRepository(Issue::class)->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issueDb);
        $this->assertSame('PT1H', $issueDb->getSendingDuration());
        // saved to the newsletter for next time
        $this->em->clear();
        $newsletterDb = $this->em->getRepository(\App\Entity\Newsletter::class)->find($newsletter->getId());
        $this->assertSame('PT1H', $newsletterDb?->getMeta()->sending_duration);

        // 2 sends over 1h => second one is delayed by 30 minutes
        $transport = $this->transport('async');
        $transport->throwExceptions()->process(1);
        $delays = [];
        foreach ($transport->queue() as $envelope) {
            $stamp = $envelope->envelope->last(\Symfony\Component\Messenger\Stamp\DelayStamp::class);
            $delays[] = $stamp?->getDelay();
        }
        $this->assertContains(0, $delays);
        $this->assertContains(1800 * 1000, $delays);
    }

    public function testSendIssueInvalidSendingDuration(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = IssueFactory::createOne(['newsletter' => $newsletter, 'status' => IssueStatus::DRAFT]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
            ['sending_duration' => 'P99D'],
        );

        $this->assertSame(422, $response->getStatusCode());
    }

    public function test_during_trial(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-02-21'));

        $newsletter = NewsletterFactory::createOne([
            'organization_id' => 1,
        ]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::SUBSCRIBED,
            'lists' => [$list],
        ]);

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'list_ids' => [$list->getId()],
            'content' => 'content',
        ]);

        $license = PostLicense::trial();
        $license->emails = 1000;

        BillingFake::enableForSymfony(
            $this->container,
            [1 => new ResolvedLicense(ResolvedLicenseType::TRIAL, $license)],
        );

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('Cannot send issues during trial. Please upgrade your subscription.', $json['message']);

        $repository = $this->em->getRepository(Issue::class);
        $issue = $repository->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $issue);
        $this->assertSame(IssueStatus::DRAFT, $issue->getStatus());
    }

    public function test_send_issue_rate_limit(): void
    {
        static::mockTime(new \DateTimeImmutable('2025-02-21'));

        $newsletter = NewsletterFactory::createOne([
            'organization_id' => 1,
        ]);
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);

        $subscriber = SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::SUBSCRIBED,
            'lists' => [$list],
        ]);

        $issueSent = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::SENT,
            'list_ids' => [$list->getId()],
            'content' => "content",
        ]);

        $sends = SendFactory::createMany(10, [
            'status' => SendStatus::SENT,
            'issue' => $issueSent,
            'newsletter' => $newsletter,
            'created_at' => new \DateTimeImmutable('2025-02-21'),
        ]);

        $issue = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'list_ids' => [$list->getId()],
            'content' => "content",
        ]);

        $license = PostLicense::trial();
        $license->emails = 10;

        BillingFake::enableForSymfony(
            $this->container,
            [1 => new ResolvedLicense(ResolvedLicenseType::SUBSCRIPTION, $license)],
        );

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
        );

        $this->assertSame(422, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('would_exceed_limit', $json['message']);
        $this->assertArrayHasKey('data', $json);
        $this->assertIsArray($json['data']);
        $this->assertSame(10, $json['data']['limit']);
        $this->assertSame(1, $json['data']['exceed_amount']);
    }

}
