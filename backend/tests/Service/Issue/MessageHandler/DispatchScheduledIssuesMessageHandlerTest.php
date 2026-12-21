<?php

namespace App\Tests\Service\Issue\MessageHandler;

use App\Entity\Issue;
use App\Entity\Type\IssueStatus;
use App\Entity\Type\SubscriberStatus;
use App\Service\Issue\Message\DispatchScheduledIssuesMessage;
use App\Service\Issue\Message\SendIssueMessage;
use App\Service\Issue\MessageHandler\DispatchScheduledIssuesMessageHandler;
use App\Tests\Case\KernelTestCase;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\SubscriberFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DispatchScheduledIssuesMessageHandler::class)]
class DispatchScheduledIssuesMessageHandlerTest extends KernelTestCase
{
    public function testDispatchesDueIssuesOnly(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $list = NewsletterListFactory::createOne(['newsletter' => $newsletter]);
        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberStatus::SUBSCRIBED,
            'lists' => [$list],
        ]);

        $due = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::SCHEDULED,
            'list_ids' => [$list->getId()],
            'scheduled_at' => new \DateTimeImmutable('-1 minute'),
        ]);
        $future = IssueFactory::createOne([
            'newsletter' => $newsletter,
            'status' => IssueStatus::SCHEDULED,
            'list_ids' => [$list->getId()],
            'scheduled_at' => new \DateTimeImmutable('+1 hour'),
        ]);

        $handler = $this->getContainer()->get(DispatchScheduledIssuesMessageHandler::class);
        $this->assertInstanceOf(DispatchScheduledIssuesMessageHandler::class, $handler);
        $handler(new DispatchScheduledIssuesMessage());

        $this->em->clear();
        $repo = $this->em->getRepository(Issue::class);
        $dueDb = $repo->find($due->getId());
        $futureDb = $repo->find($future->getId());
        $this->assertSame(IssueStatus::SENDING, $dueDb?->getStatus());
        $this->assertNotNull($dueDb->getSendingAt());
        $this->assertSame(1, $dueDb->getTotalSendable());
        $this->assertSame(IssueStatus::SCHEDULED, $futureDb?->getStatus());

        $queue = $this->transport('async')->queue();
        $queue->assertCount(1);
        $message = $queue->first()->getMessage();
        $this->assertInstanceOf(SendIssueMessage::class, $message);
        $this->assertSame($due->getId(), $message->getIssueId());
    }
}
