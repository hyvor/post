<?php

namespace App\Api\Console\Input\Issue;

use App\Service\Issue\SendingDuration;
use Symfony\Component\Validator\Constraints as Assert;

class SendIssueInput
{
    /**
     * ISO 8601 duration to spread the sending over (e.g. PT1H, P1D).
     * null = send as fast as possible.
     */
    #[Assert\Choice(choices: SendingDuration::ALLOWED, message: 'Invalid sending duration.')]
    public ?string $sending_duration = null;
}
