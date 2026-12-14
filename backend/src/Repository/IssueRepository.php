<?php

namespace App\Repository;

use App\Entity\Domain;
use App\Entity\Issue;
use App\Entity\SendingProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Issue>
 */
class IssueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Issue::class);
    }

    /**
     * Moves all issues of a sending profile to another one.
     */
    public function replaceSendingProfile(SendingProfile $from, SendingProfile $to): void
    {
        $this->createQueryBuilder('i')
            ->update()
            ->set('i.sending_profile', ':to')
            ->where('i.sending_profile = :from')
            ->setParameter('to', $to)
            ->setParameter('from', $from)
            ->getQuery()
            ->execute();
    }

    /**
     * Moves issues that use a sending profile of the given domain to the system sending profile
     * of their newsletter. Used before the domain is deleted. Its sending profiles are then
     * deleted by the database (ON DELETE CASCADE), which would fail while issues still use them.
     */
    public function moveToSystemSendingProfileByDomain(Domain $domain): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            <<<SQL
            UPDATE issues SET sending_profile_id = (
                SELECT system.id FROM sending_profiles system
                WHERE system.newsletter_id = issues.newsletter_id AND system.is_system
            )
            WHERE sending_profile_id IN (SELECT id FROM sending_profiles WHERE domain_id = :domain)
            SQL,
            ['domain' => $domain->getId()],
        );
    }

    //    /**
    //     * @return NewsletterList[] Returns an array of NewsletterList objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?NewsletterList
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
