<?php

namespace App\Repository;

use App\Entity\Domain;
use App\Entity\SendingProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SendingProfile>
 */
class SendingProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SendingProfile::class);
    }

    /**
     * Makes the system sending profile the default when the current default
     * of its newsletter uses the given domain. Used before the domain is deleted,
     * since its sending profiles are deleted by the database (ON DELETE CASCADE).
     */
    public function makeSystemDefaultIfDefaultUsesDomain(Domain $domain): void
    {
        $this->getEntityManager()->getConnection()->executeStatement(
            <<<SQL
            UPDATE sending_profiles SET is_default = TRUE
            WHERE is_system AND newsletter_id IN (
                SELECT newsletter_id FROM sending_profiles WHERE domain_id = :domain AND is_default
            )
            SQL,
            ['domain' => $domain->getId()],
        );
    }

    //    /**
    //     * @return SendingEmail[] Returns an array of SendingEmail objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?SendingEmail
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
