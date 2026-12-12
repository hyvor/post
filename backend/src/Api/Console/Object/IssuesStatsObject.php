<?php

namespace App\Api\Console\Object;

use OpenApi\Attributes as OA;

class IssuesStatsObject
{
    /**
     * Issue counts by status (every status is present)
     * @var array<string, int>
     */
    #[OA\Property(
        type: 'object',
        additionalProperties: new OA\AdditionalProperties(type: 'integer'),
        example: ['draft' => 2, 'scheduled' => 0, 'sending' => 0, 'sent' => 3],
    )]
    public array $by_status;

    /**
     * @param array<string, int> $byStatus
     */
    public function __construct(array $byStatus)
    {
        $this->by_status = $byStatus;
    }
}
