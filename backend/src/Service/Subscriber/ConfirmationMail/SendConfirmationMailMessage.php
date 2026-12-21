<?php

namespace App\Service\Subscriber\ConfirmationMail;

use App\Service\App\Messenger\MessageTransport;
use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage(MessageTransport::ASYNC)]
readonly class SendConfirmationMailMessage
{
    /**
     * @param int[] $listIds lists to add to the subscriber once they confirm.
     *                       Used when an existing subscriber subscribes again
     *                       through the public form.
     */
    public function __construct(
        private int $subscriberId,
        private array $listIds = [],
    ) {}

    public function getSubscriberId(): int
    {
        return $this->subscriberId;
    }

    /**
     * @return int[]
     */
    public function getListIds(): array
    {
        return $this->listIds;
    }
}
