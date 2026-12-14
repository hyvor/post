<?php

namespace App\Tests\Api\Console\Issue;

use App\Api\Console\Controller\IssuesController;
use App\Entity\Issue;
use App\Entity\Type\IssueStatus;
use App\Entity\Type\SubscriberStatus;
use App\Service\Issue\Message\SendIssueMessage;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use Hyvor\Internal\Billing\BillingFake;
use Hyvor\Internal\Billing\License\PostLicense;
use Hyvor\Internal\Billing\License\Resolved\ResolvedLicense;
use Hyvor\Internal\Billing\License\Resolved\ResolvedLicenseType;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(IssuesController::class)]
class ScheduleIssueTest extends WebTestCase
{
    public function testSchedule(): void
    {
        $newsletter = NewsletterFactory::createOne(['organization_id' => 1]);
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
            'sending_profile' => SendingProfileFactory::createOne(),
        ]);

        $license = PostLicense::trial();
        $license->emails = 10;
        BillingFake::enableForSymfony(
            $this->container,
            [1 => new ResolvedLicense(ResolvedLicenseType::SUBSCRIPTION, $license)],
        );

        $at = time() + 3600;
        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
            ['schedule_at' => $at],
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('scheduled', $json['status']);
        $this->assertSame($at, $json['scheduled_at']);

        $this->transport('async')->queue()->assertCount(0);

        $db = $this->em->getRepository(Issue::class)->find($issue->getId());
        $this->assertInstanceOf(Issue::class, $db);
        $this->assertSame(IssueStatus::SCHEDULED, $db->getStatus());
        $this->assertNotNull($db->getHtml());
    }

    public function testSchedulePast(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = IssueFactory::createOne(['newsletter' => $newsletter, 'status' => IssueStatus::DRAFT]);

        $response = $this->consoleApi(
            $newsletter,
            'POST',
            "/issues/" . $issue->getId() . "/send",
            ['schedule_at' => time() - 60],
        );

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('schedule_at must be in the future.', $this->getJson()['message']);
    }

    private function scheduledIssue(\App\Entity\Newsletter $newsletter): Issue
    {
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::SUBSCRIBED,
            'lists' => [$list],
        ]);

        return IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::SCHEDULED,
            'list_ids' => [$list->getId()],
            'scheduled_at' => new \DateTimeImmutable('+1 day'),
        ]);
    }

    public function testUnschedule(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = $this->scheduledIssue($newsletter);

        $response = $this->consoleApi(
            $newsletter,
            'PATCH',
            "/issues/" . $issue->getId() . "/schedule",
            ['schedule_at' => null],
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('draft', $json['status']);
        $this->assertNull($json['scheduled_at']);
    }

    public function testReschedule(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = $this->scheduledIssue($newsletter);

        $at = time() + 7200;
        $response = $this->consoleApi(
            $newsletter,
            'PATCH',
            "/issues/" . $issue->getId() . "/schedule",
            ['schedule_at' => $at],
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('scheduled', $json['status']);
        $this->assertSame($at, $json['scheduled_at']);
    }

    public function testSendNow(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = $this->scheduledIssue($newsletter);

        $response = $this->consoleApi(
            $newsletter,
            'PATCH',
            "/issues/" . $issue->getId() . "/schedule",
            ['send_now' => true],
        );

        $this->assertSame(200, $response->getStatusCode());
        $json = $this->getJson();
        $this->assertSame('sending', $json['status']);
        $this->assertNull($json['scheduled_at']);
        $this->assertNotNull($json['sending_at']);

        $queue = $this->transport('async')->queue();
        $queue->assertCount(1);
        $this->assertInstanceOf(SendIssueMessage::class, $queue->first()->getMessage());
    }

    public function testUpdateScheduleNotScheduled(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $issue = IssueFactory::createOne(['newsletter' => $newsletter, 'status' => IssueStatus::DRAFT]);

        $response = $this->consoleApi(
            $newsletter,
            'PATCH',
            "/issues/" . $issue->getId() . "/schedule",
            ['send_now' => true],
        );

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('Issue is not scheduled.', $this->getJson()['message']);
    }
}
