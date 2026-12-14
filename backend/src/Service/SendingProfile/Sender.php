<?php

namespace App\Service\SendingProfile;

use App\Entity\Issue;
use App\Entity\SendingProfile;

/**
 * Who an email is sent from: the values of a sending profile, or a snapshot of them saved on an issue
 * when it was sent (so that sent issues are not affected by later edits/deletion of the profile).
 */
final readonly class Sender
{
    public function __construct(
        public string  $fromEmail,
        public ?string $fromName,
        public ?string $replyToEmail,
        public ?string $brandName,
        public ?string $brandLogo,
        public ?string $brandUrl,
    ) {}

    public static function fromSendingProfile(SendingProfile $sendingProfile): self
    {
        return new self(
            fromEmail: $sendingProfile->getFromEmail(),
            fromName: $sendingProfile->getFromName(),
            replyToEmail: $sendingProfile->getReplyToEmail(),
            brandName: $sendingProfile->getBrandName(),
            brandLogo: $sendingProfile->getBrandLogo(),
            brandUrl: $sendingProfile->getBrandUrl(),
        );
    }

    /**
     * The snapshot saved on the issue when it was sent, or null if it has not been sent yet.
     */
    public static function fromIssueSnapshot(Issue $issue): ?self
    {
        $fromEmail = $issue->getFromEmail();

        if ($fromEmail === null) {
            return null;
        }

        return new self(
            fromEmail: $fromEmail,
            fromName: $issue->getFromName(),
            replyToEmail: $issue->getReplyToEmail(),
            brandName: $issue->getBrandName(),
            brandLogo: $issue->getBrandLogo(),
            brandUrl: $issue->getBrandUrl(),
        );
    }
}
