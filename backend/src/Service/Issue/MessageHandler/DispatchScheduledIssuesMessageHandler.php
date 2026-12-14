<?php

namespace App\Service\Issue\MessageHandler;

use App\Entity\Issue;
use App\Entity\Type\IssueStatus;
use App\Service\Issue\Message\DispatchScheduledIssuesMessage;
use App\Service\Issue\Message\SendIssueMessage;
use App\Service\Issue\SendService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Finds scheduled issues whose schedule time has been reached and starts sending them.
 */
#[AsMessageHandler]
class DispatchScheduledIssuesMessageHandler
{
    use ClockAwareTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private SendService $sendService,
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(DispatchScheduledIssuesMessage $message): void
    {
        $now = $this->now();

        /** @var Issue[] $issues */
        $issues = $this->em->getRepository(Issue::class)
            ->createQueryBuilder('i')
            ->where('i.status = :status')
            ->andWhere('i.scheduled_at <= :now')
            ->setParameter('status', IssueStatus::SCHEDULED)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        foreach ($issues as $issue) {
            $this->em->refresh($issue);

            // the issue may have been unscheduled in the meantime
            if ($issue->getStatus() !== IssueStatus::SCHEDULED) {
                continue;
            }

            // atomically claim the issue, so it is never dispatched twice
            $claimed = $this->em->createQueryBuilder()
                ->update(Issue::class, 'i')
                ->set('i.status', ':sending')
                ->set('i.sending_at', ':now')
                ->set('i.total_sendable', ':total')
                ->set('i.updated_at', ':now')
                ->where('i.id = :id')
                ->andWhere('i.status = :scheduled')
                ->setParameter('sending', IssueStatus::SENDING)
                ->setParameter('scheduled', IssueStatus::SCHEDULED)
                ->setParameter('now', $now)
                ->setParameter('total', $this->sendService->getSendableSubscribersCount($issue))
                ->setParameter('id', $issue->getId())
                ->getQuery()
                ->execute();

            if ($claimed === 1) {
                $this->bus->dispatch(new SendIssueMessage($issue->getId()));
            }
        }
    }
}
