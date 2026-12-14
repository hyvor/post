<?php

namespace App\Api\Console\Input\Issue;

use Symfony\Component\Validator\Constraints as Assert;

class SendIssueInput
{
    /**
     * Unix timestamp in the future. null to send immediately.
     */
    #[Assert\Type('int')]
    #[Assert\Positive]
    public ?int $schedule_at = null;
}
