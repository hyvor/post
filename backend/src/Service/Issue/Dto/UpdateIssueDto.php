<?php

namespace App\Service\Issue\Dto;

use App\Entity\SendingProfile;
use App\Entity\Type\IssueStatus;
use App\Entity\Issue;
use App\Util\OptionalPropertyTrait;

/**
 * @phpstan-import-type SendingProfileSnapshot from Issue
 */
class UpdateIssueDto
{
    use OptionalPropertyTrait;

    public ?string $subject;
    public ?string $content;
    public SendingProfile $sendingProfile;
    public IssueStatus $status;
    /**
     * @var array<int>
     */
    public array $lists;
    public string $html;
    public string $text;
    public \DateTimeImmutable $sendingAt;
    public \DateTimeImmutable $sentAt;
    public int $totalSendable;
    /**
     * @var SendingProfileSnapshot
     */
    public array $sendingProfileSnapshot;
}
