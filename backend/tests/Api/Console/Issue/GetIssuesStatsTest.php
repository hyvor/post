<?php

namespace App\Tests\Api\Console\Issue;

use App\Api\Console\Controller\IssuesController;
use App\Entity\Type\IssueStatus;
use App\Service\Issue\IssueService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(IssuesController::class)]
#[CoversClass(IssueService::class)]
class GetIssuesStatsTest extends WebTestCase
{
    public function testCountsByStatus(): void
    {
        $newsletter = NewsletterFactory::createOne();
        IssueFactory::createMany(2, ['newsletter' => $newsletter, 'status' => IssueStatus::DRAFT]);
        IssueFactory::createMany(3, ['newsletter' => $newsletter, 'status' => IssueStatus::SENT]);
        IssueFactory::createOne(['status' => IssueStatus::SENT]); // other newsletter

        $response = $this->consoleApi($newsletter, 'GET', '/issues/stats');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([
            'by_status' => [
                'draft' => 2,
                'scheduled' => 0,
                'sending' => 0,
                'sent' => 3,
            ],
        ], $this->getJson());
    }
}
