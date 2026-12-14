<?php

namespace App\Api\Console\Controller\Org;

use App\Api\Console\Input\Domain\CreateDomainInput;
use App\Api\Console\Object\DomainObject;
use App\Entity\Domain;
use App\Service\AppConfig;
use App\Service\Domain\CreateDomainException;
use App\Service\Domain\DeleteDomainException;
use App\Service\Domain\DomainService;
use App\Service\Domain\VerifyDomainException;
use Hyvor\Internal\CloudApi\ConsoleApiAuth\ConsoleAuthResults;
use Hyvor\Internal\CloudApi\ConsoleApiAuth\OrgEndpoint;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

class DomainsController extends AbstractController
{

    public function __construct(
        private DomainService $domainService,
        private AppConfig $appConfig,
    ) {}

    private function resolveDomainEntity(string $id): Domain
    {
        $domain = $this->domainService->getDomainById((int)$id);

        if (!$domain) {
            throw new BadRequestHttpException('Domain not found');
        }

        return $domain;
    }

    #[Route('/domains', methods: 'GET')]
    #[OrgEndpoint]
    #[OA\Get(
        description: 'Get sending domains registered by the current organization. Supports searching by name and pagination. Results are ordered by domain name.',
        summary: 'Get domains of the current organization',
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', required: false, schema: new OA\Schema(type: 'string'), description: 'Only domains containing this text'),
            new OA\Parameter(name: 'verified', in: 'query', required: false, schema: new OA\Schema(type: 'boolean'), description: 'Only domains that can be used to send emails (active)'),
            new OA\Parameter(name: 'limit', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 25, maximum: 100)),
            new OA\Parameter(name: 'offset', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 0)),
        ],
    )]
    #[OA\Response(
        response: 200,
        description: 'List of domains',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: DomainObject::class)),
        ),
    )]
    public function list(ConsoleAuthResults $consoleAuth, Request $request): JsonResponse
    {
        $limit = min(max($request->query->getInt('limit', 25), 1), 100);
        $offset = max($request->query->getInt('offset', 0), 0);
        $search = $request->query->get('search');

        $domains = $this->domainService->searchDomainsOfOrganization(
            $consoleAuth->getOrganizationId(),
            is_string($search) ? $search : null,
            $request->query->getBoolean('verified'),
            $limit,
            $offset,
        );
        return $this->json(array_map(fn(Domain $domain) => new DomainObject($domain), $domains));
    }

    #[Route('/domains', methods: 'POST')]
    #[OrgEndpoint]
    #[OA\Post(
        description: 'Registers a new sending domain for the current organization. The domain must be verified before it can be used to send emails.',
        summary: 'Create a domain',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the created domain object.',
        content: new Model(type: DomainObject::class),
    )]
    public function create(
        #[MapRequestPayload] CreateDomainInput $input,
        ConsoleAuthResults $consoleAuth,
    ): JsonResponse {
        $user = $consoleAuth->getNullableUser();
        assert($user !== null);
        $organizationId = $consoleAuth->getOrganizationId();

        if ($input->domain === $this->appConfig->getSystemMailDomain()) {
            throw new BadRequestHttpException('This domain is reserved and cannot be registered');
        }

        $domainInDb = $this->domainService->getDomainByDomainName($input->domain);

        if ($domainInDb) {
            throw new BadRequestHttpException(
                $domainInDb->getOrganizationId() === $organizationId ?
                    'This domain is already registered' :
                    'This domain is already registered by another organization',
            );
        }

        try {
            $domain = $this->domainService->createDomain($input->domain, $user->id, $organizationId);
            return $this->json(new DomainObject($domain));
        } catch (CreateDomainException) {
            throw new BadRequestHttpException('Failed to create domain. Contact support for more details');
        }
    }

    #[Route('/domains/{id}/verify', methods: 'POST')]
    #[OrgEndpoint]
    #[OA\Post(
        description: 'Verifies the DNS records of a domain owned by the current organization.',
        summary: 'Verify a domain',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns the verification result and the domain object.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'data', type: 'object'),
                new OA\Property(property: 'domain', ref: new Model(type: DomainObject::class)),
            ],
        ),
    )]
    public function verify(string $id, ConsoleAuthResults $consoleAuth): JsonResponse
    {
        $domain = $this->resolveDomainEntity($id);

        if ($domain->getOrganizationId() !== $consoleAuth->getOrganizationId()) {
            throw new BadRequestHttpException('Your current organization does not own this domain');
        }

        if ($domain->isVerifiedInRelay()) {
            throw new UnprocessableEntityHttpException('Domain already verified');
        }

        try {
            $result = $this->domainService->verifyDomain($domain);
            return $this->json([
                'data' => $result,
                'domain' => new DomainObject($domain),
            ]);
        } catch (VerifyDomainException) {
            throw new BadRequestHttpException('Failed to verify domain. Contact support for more details');
        }
    }

    #[Route('/domains/{id}', methods: 'DELETE')]
    #[OrgEndpoint]
    #[OA\Delete(
        description: 'Deletes a domain owned by the current organization.',
        summary: 'Delete a domain',
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns an empty object on success.',
        content: new OA\JsonContent(),
    )]
    public function delete(string $id, ConsoleAuthResults $consoleAuth): JsonResponse
    {
        $domain = $this->resolveDomainEntity($id);

        if ($domain->getOrganizationId() !== $consoleAuth->getOrganizationId()) {
            throw new BadRequestHttpException('Your current organization does not own this domain');
        }

        try {
            $this->domainService->deleteDomain($domain);
            return $this->json([]);
        } catch (DeleteDomainException $e) {
            throw new BadRequestHttpException('Failed to delete domain: ' . $e->getMessage());
        }
    }
}
