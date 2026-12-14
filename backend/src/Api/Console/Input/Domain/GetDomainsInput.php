<?php

namespace App\Api\Console\Input\Domain;

use Symfony\Component\Validator\Constraints as Assert;

class GetDomainsInput
{
    #[Assert\Range(min: 1, max: 100)]
    public int $limit = 25;

    #[Assert\PositiveOrZero]
    public int $offset = 0;

    /**
     * Case-insensitive search in the domain name
     */
    public ?string $search = null;

    /**
     * Only domains that can be used to send emails (active)
     */
    public bool $verified = false;
}
