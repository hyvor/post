<?php

namespace App\Service\SendingProfile;

class SendingProfileLimitException extends \RuntimeException
{
    public function __construct(int $limit)
    {
        parent::__construct("You can have at most $limit sending profiles.");
    }
}
