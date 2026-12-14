<?php

namespace App\Api\Console\Input\SendingProfile;

use Symfony\Component\Validator\Constraints as Assert;

class CreateSendingProfileInput
{

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Assert\Email]
    public string $from_email;

    /**
     * ID of the domain of from_email. When not given, it is resolved from the from_email's domain.
     */
    #[Assert\Positive]
    public ?int $domain_id = null;

    #[Assert\Length(max: 255)]
    #[Assert\Type('string')]
    public ?string $from_name;

    #[Assert\Length(max: 255)]
    #[Assert\Email]
    public ?string $reply_to_email;

    #[Assert\Length(max: 255)]
    #[Assert\Type('string')]
    public ?string $brand_name;

    #[Assert\Url]
    public ?string $brand_logo;

    #[Assert\Url]
    public ?string $brand_url;
}
