<?php

namespace App\Service\NewsletterList;

use App\Entity\NewsletterList;
use App\Entity\Newsletter;
use App\Entity\Type\SubscriberStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\NewsletterList\Exception\ListsNotFoundException;
use Symfony\Component\Clock\ClockAwareTrait;

class NewsletterListService
{

    use ClockAwareTrait;

    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    public const int MAX_LIST_DEFINITIONS_PER_NEWSLETTER = 20;

    public function getListCounter(Newsletter $newsletter): int
    {
        return $this->em
            ->getRepository(NewsletterList::class)
            ->count([
                'newsletter' => $newsletter,
            ]);
    }

    public function isNameAvailable(
        Newsletter $newsletter,
        string $name,
    ): bool {
        return $this->em
                ->getRepository(NewsletterList::class)
                ->count([
                    'newsletter' => $newsletter,
                    'name' => $name,
                ]) === 0;
    }

    public function createNewsletterList(
        Newsletter $newsletter,
        string $name,
        ?string $description,
    ): NewsletterList {
        $list = new NewsletterList()
            ->setNewsletter($newsletter)
            ->setName($name)
            ->setDescription($description)
            ->setCreatedAt($this->now())
            ->setUpdatedAt($this->now());

        $this->em->persist($list);
        $this->em->flush();

        return $list;
    }

    public function deleteNewsletterList(NewsletterList $list): void
    {
        $list->setDeletedAt($this->now());
        $this->em->persist($list);
        $this->em->flush();
    }

    public function getListById(int $id): ?NewsletterList
    {
        return $this->em->getRepository(NewsletterList::class)->find($id);
    }

    /**
     * @return NewsletterList[]
     */
    public function getListsOfNewsletter(Newsletter $newsletter): array
    {
        return $this->em
            ->getRepository(NewsletterList::class)
            ->findBy(
                [
                    'newsletter' => $newsletter,
                    'deleted_at' => null,
                ],
                ['id' => 'ASC'],
            );
    }

    public function updateNewsletterList(NewsletterList $list, string $name, ?string $description): NewsletterList
    {
        $list
            ->setName($name)
            ->setDescription($description)
            ->setUpdatedAt($this->now());

        $this->em->persist($list);
        $this->em->flush();

        return $list;
    }

    /**
     * @param array<int> $listIds
     * @return ?non-empty-array<int> null if all found, otherwise, an array of missing ids
     */
    public function getMissingListIdsOfNewsletter(Newsletter $newsletter, array $listIds): ?array
    {
        $qb = $this->em->createQueryBuilder();
        $qb
            ->select('l.id')
            ->from(NewsletterList::class, 'l')
            ->where('l.newsletter = :newsletter')
            ->andWhere($qb->expr()->in('l.id', ':listIds'))
            ->setParameter('newsletter', $newsletter)
            ->setParameter('listIds', $listIds);

        $result = $qb->getQuery()->getScalarResult();

        $existingIds = array_column($result, 'id');
        $missingIds = array_diff($listIds, $existingIds);

        return count($missingIds) === 0 ? null : array_values($missingIds);
    }

    /**
     * @param int[] $ids
     * @return NewsletterList[]
     */
    public function getListsByIds(Newsletter $newsletter, array $ids): array
    {
        $qb = $this->em->createQueryBuilder();
        $qb
            ->select('l')
            ->from(NewsletterList::class, 'l')
            ->where('l.newsletter = :newsletter')
            ->andWhere($qb->expr()->in('l.id', ':ids'))
            ->setParameter('newsletter', $newsletter)
            ->setParameter('ids', $ids);

        /** @var array<int, NewsletterList> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
    }

    /**
     * @param (string|int)[] $listIdsOrNames
     * @return NewsletterList[]
     * @throws ListsNotFoundException
     */
    public function resolveLists(Newsletter $newsletter, array $listIdsOrNames): array
    {
        $listIds = [];
        $listNames = [];

        foreach ($listIdsOrNames as $listIdOrName) {
            if (is_int($listIdOrName)) {
                $listIds[] = $listIdOrName;
            } elseif (is_string($listIdOrName)) {
                $listNames[] = $listIdOrName;
            }
        }

        $resolvedLists = [];

        if (count($listIds) > 0) {
            $resolvedLists = $this->getListsByIds($newsletter, $listIds);

            if (count($resolvedLists) !== count($listIds)) {
                $resolvedListIds = array_map(fn($l) => $l->getId(), $resolvedLists);
                $missingIds = array_diff($listIds, $resolvedListIds);
                throw new ListsNotFoundException(
                    "Lists with IDs " . implode(', ', $missingIds) . " not found",
                );
            }
        }

        if (count($listNames) > 0) {
            $listsByName = $this->getListsByNames($newsletter, $listNames);

            foreach ($listsByName as $list) {
                if (!in_array($list, $resolvedLists)) {
                    $resolvedLists[] = $list;
                }
            }

            if (count($listsByName) !== count($listNames)) {
                $resolvedListNames = array_map(fn($l) => $l->getName(), $listsByName);
                $missingNames = array_diff($listNames, $resolvedListNames);
                throw new ListsNotFoundException(
                    "Lists with names " . implode(', ', $missingNames) . " not found",
                );
            }
        }

        return $resolvedLists;
    }

    /**
     * @param string[] $names
     * @return NewsletterList[]
     */
    public function getListsByNames(Newsletter $newsletter, array $names): array
    {
        $qb = $this->em->createQueryBuilder();
        $qb
            ->select('l')
            ->from(NewsletterList::class, 'l')
            ->where('l.newsletter = :newsletter')
            ->andWhere($qb->expr()->in('l.name', ':names'))
            ->setParameter('newsletter', $newsletter)
            ->setParameter('names', $names);

        /** @var array<int, NewsletterList> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
    }

    /**
     * @param int[] $listIds
     * @return array<int, int>  key: list_id, value: subscriber_count
     */
    public function getSubscriberCountOfLists(array $listIds): array
    {
        $qb = $this->em->createQueryBuilder();

        $qb
            ->select('l.id AS list_id, COUNT(s.id) AS subscriber_count')
            ->from(NewsletterList::class, 'l')
            ->leftJoin('l.subscribers', 's', 'WITH', 's.status = :subscribed')
            ->where($qb->expr()->in('l.id', ':listIds'))
            ->setParameter('subscribed', SubscriberStatus::SUBSCRIBED)
            ->setParameter('listIds', $listIds)
            ->groupBy('l.id');

        /** @var array<int, array<string, string>> $result */
        $result = $qb->getQuery()->getScalarResult();

        $subscriberCounts = array_fill_keys($listIds, 0);
        foreach ($result as $row) {
            $subscriberCounts[(int)$row['list_id']] = (int)$row['subscriber_count'];
        }

        return $subscriberCounts;
    }
}
