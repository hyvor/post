<?php

namespace App\Service\Issue\Dto;

use App\Entity\SendingProfile;
use App\Entity\Type\IssueStatus;
use App\Util\OptionalPropertyTrait;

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
    public ?\DateTimeImmutable $scheduledAt;
    public \DateTimeImmutable $sendingAt;
    public \DateTimeImmutable $sentAt;
    public int $totalSendable;
}
