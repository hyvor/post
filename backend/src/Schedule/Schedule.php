<?php

namespace App\Schedule;

use App\Service\Import\Message\DeleteImportedCsvMessage;
use App\Service\Subscriber\Message\ClearPendingSubscribersMessage;
use App\Service\Subscriber\Message\DeleteOldSubscriberExportsMessage;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule as SymfonySchedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

#[AsSchedule()]
class Schedule implements ScheduleProviderInterface
{
    public function __construct(
        private LockFactory $lockFactory
    ) {
    }

    public function getSchedule(): SymfonySchedule
    {
        return new SymfonySchedule()
            ->add(RecurringMessage::every('1 day', new ClearPendingSubscribersMessage))
            ->add(RecurringMessage::every('1 day', new DeleteImportedCsvMessage))
            ->add(RecurringMessage::every('1 day', new DeleteOldSubscriberExportsMessage))
            ->lock($this->lockFactory->createLock('schedule'));
    }
}
