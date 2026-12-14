<?php

namespace App\Api\Console\Input\SendingProfile;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * A sending profile that may not be saved yet, used to preview emails.
 * Values are not strictly validated, since users are still typing when previewing.
 */
class SendingProfileDraftInput
{
    #[Assert\Length(max: 255)]
    public ?string $from_email = null;

    #[Assert\Length(max: 255)]
    public ?string $from_name = null;

    #[Assert\Length(max: 255)]
    public ?string $reply_to_email = null;

    #[Assert\Length(max: 255)]
    public ?string $brand_name = null;

    #[Assert\Length(max: 2048)]
    public ?string $brand_logo = null;

    #[Assert\Length(max: 2048)]
    public ?string $brand_url = null;
}
