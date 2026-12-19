<?php

namespace App\Api\Console\Input\Issue;

use App\Util\OptionalPropertyTrait;
use Symfony\Component\Validator\Constraints as Assert;

class UpdateScheduleInput
{
    use OptionalPropertyTrait;

    /**
     * New unix timestamp (in the future) to reschedule the issue.
     * null to unschedule (moves the issue back to draft).
     */
    #[Assert\Type('int')]
    #[Assert\Positive]
    public ?int $schedule_at;

    /**
     * true to send the issue immediately.
     */
    public bool $send_now;
}
