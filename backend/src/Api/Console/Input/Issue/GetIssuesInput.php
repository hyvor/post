<?php

namespace App\Api\Console\Input\Issue;

use App\Entity\Type\IssueStatus;
use Symfony\Component\Validator\Constraints as Assert;

class GetIssuesInput
{
    #[Assert\Range(min: 1, max: 100)]
    public int $limit = 50;

    #[Assert\PositiveOrZero]
    public int $offset = 0;

    /**
     * Filter by status
     */
    public ?IssueStatus $status = null;

    /**
     * Case-insensitive search in the subject
     */
    public ?string $search = null;
}
