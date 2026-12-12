<?php

namespace App\Api\Console\Object;

use App\Entity\Issue;
use App\Entity\Type\IssueStatus;

class IssueObject
{
    public int $id;
    public string $uuid;
    public int $created_at;
    public int $updated_at;
    public ?string $subject;
    public ?string $content;
    public int $sending_profile_id;
    public IssueStatus $status;
    /**
     * @var array<int>
     */
    public array $lists;
    public ?int $scheduled_at;
    public ?int $sending_at;
    public ?int $sent_at;
    public ?string $sending_duration;

    public int $total_sends = 0;

    // set after the issue is sent
    public ?string $from_email;
    public ?string $from_name;
    public ?string $reply_to_email;

    public int $sendable_subscribers_count = 0;

    // percentages (0-100) of all sends; null when there are no sends
    public ?float $delivered_rate = null;
    public ?float $bounce_rate = null;
    public ?float $unsubscribe_rate = null;
    public ?float $complaint_rate = null;

    /**
     * @param array{delivered_rate: ?float, bounce_rate: ?float, unsubscribe_rate: ?float, complaint_rate: ?float}|null $rates
     */
    public function __construct(Issue $issue, int $sendableSubscribersCount = 0, ?array $rates = null)
    {
        $this->id = $issue->getId();
        $this->uuid = $issue->getUuid();
        $this->created_at = $issue->getCreatedAt()->getTimestamp();
        $this->updated_at = $issue->getUpdatedAt()->getTimestamp();
        $this->subject = $issue->getSubject();
        $this->content = $issue->getContent();
        $this->sending_profile_id = $issue->getSendingProfile()->getId();
        $this->status = $issue->getStatus();
        $this->lists = $issue->getListids();
        $this->scheduled_at = $issue->getScheduledAt()?->getTimestamp();
        $this->sending_at = $issue->getSendingAt()?->getTimestamp();
        $this->sent_at = $issue->getSentAt()?->getTimestamp();
        $this->sending_duration = $issue->getSendingDuration();
        $this->total_sends = $issue->getTotalSendable();
        $this->sendable_subscribers_count = $sendableSubscribersCount;

        $this->delivered_rate = $rates['delivered_rate'] ?? null;
        $this->bounce_rate = $rates['bounce_rate'] ?? null;
        $this->unsubscribe_rate = $rates['unsubscribe_rate'] ?? null;
        $this->complaint_rate = $rates['complaint_rate'] ?? null;
    }
}
