<?php

namespace App\Api\Sudo\Resolver;

use App\Entity\Approval;
use App\Entity\Issue;
use App\Entity\Newsletter;
use App\Entity\SubscriberImport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EntityResolver implements ValueResolverInterface
{
    public const ENTITIES = [
        'approvals' => Approval::class,
        'subscriber-imports' => SubscriberImport::class,
        'newsletters' => Newsletter::class,
        'issues' => Issue::class,
    ];

    public function __construct(
        private EntityManagerInterface $em,
    )
    {
    }

    /**
     * @return iterable<mixed>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $controllerName = $argument->getControllerName();
        if (!str_starts_with($controllerName, 'App\Api\Sudo\Controller\\')) {
            return [];
        }

        $argumentType = $argument->getType();

        if (!$argumentType || !str_starts_with($argumentType, 'App\Entity\\')) {
            return [];
        }

        $id = $request->attributes->get('id');
        $id = is_string($id) ? (int)$id : null;

        if (!$id) {
            throw new BadRequestException('Invalid ID');
        }

        $route = rawurldecode($request->getPathInfo());
        $route = str_replace('/api/sudo', '', $route);

        $parts = explode('/', $route);
        $path = $parts[1] ?? null;

        if (!$path) {
            throw new \Exception('Invalid resource');
        }

        $entityClass = self::ENTITIES[$path] ?? null;

        if (!$entityClass) {
            throw new \Exception('Entity for ' . $path . ' not found');
        }

        $repository = $this->em->getRepository($entityClass);
        $entity = $repository->find($id);

        if (!$entity) {
            throw new NotFoundHttpException('Entity not found');
        }

        return [$entity];
    }
}