<?php

namespace App\Tests\Api\Console\Domain;

use App\Api\Console\Controller\Org\DomainsController;
use App\Api\Console\Object\DomainObject;
use App\Entity\Domain;
use App\Entity\Type\RelayDomainStatus;
use App\Service\Domain\DomainService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\DomainFactory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DomainsController::class)]
#[CoversClass(DomainService::class)]
#[CoversClass(DomainObject::class)]
#[CoversClass(Domain::class)]
class GetDomainsTest extends WebTestCase
{
    // TODO: tests for authentication

    public function testListDomainsEmpty(): void
    {
        $response = $this->consoleApi(
            null,
            'GET',
            '/domains',
        );

        $this->assertSame(200, $response->getStatusCode());

        $data = $this->getJson();
        $this->assertCount(0, $data);
    }

    public function testListDomainsNonEmpty(): void
    {
        $domains = DomainFactory::createMany(5, ['organization_id' => 1]);
        DomainFactory::createMany(1, ['organization_id' => 2]);

        $response = $this->consoleApi(
            null,
            'GET',
            '/domains',
        );

        $this->assertSame(200, $response->getStatusCode());

        $content = $response->getContent();
        $this->assertNotFalse($content);
        $this->assertJson($content);

        $data = json_decode($content, true);
        $this->assertIsArray($data);
        $this->assertSame(5, count($data));
    }

    private function createSearchDomains(): void
    {
        DomainFactory::createOne(['organization_id' => 1, 'domain' => 'alpha.com', 'relay_status' => RelayDomainStatus::ACTIVE]);
        DomainFactory::createOne(['organization_id' => 1, 'domain' => 'beta.com', 'relay_status' => RelayDomainStatus::PENDING]);
        DomainFactory::createOne(['organization_id' => 1, 'domain' => 'alphabet.io', 'relay_status' => RelayDomainStatus::WARNING]);
        DomainFactory::createOne(['organization_id' => 2, 'domain' => 'alpha.org', 'relay_status' => RelayDomainStatus::ACTIVE]);
    }

    /**
     * @param array<string, string> $parameters
     * @return string[]
     */
    private function listNames(array $parameters): array
    {
        $this->createSearchDomains();
        $this->consoleApi(null, 'GET', '/domains', parameters: $parameters);
        $names = array_column($this->getJson(), 'domain');
        sort($names);
        return $names;
    }

    public function testSearch(): void
    {
        $this->assertSame(['alpha.com', 'alphabet.io'], $this->listNames(['search' => 'ALPHA']));
    }

    public function testSearchWildcardsAreLiteral(): void
    {
        $this->assertSame([], $this->listNames(['search' => '%']));
    }

    public function testVerifiedOnly(): void
    {
        $this->assertSame(['alpha.com', 'alphabet.io'], $this->listNames(['verified' => '1']));
    }

    public function testPagination(): void
    {
        $this->assertCount(2, $this->listNames(['limit' => '2']));
    }

    public function testPaginationOffset(): void
    {
        $this->assertCount(1, $this->listNames(['limit' => '2', 'offset' => '2']));
    }
}
