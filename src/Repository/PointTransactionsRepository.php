<?php

namespace App\Repository;

use App\Entity\PointTransactions;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PointTransactions>
 *
 * @method PointTransactions|null find($id, $lockMode = null, $lockVersion = null)
 * @method PointTransactions|null findOneBy(array $criteria, array $orderBy = null)
 * @method PointTransactions[]    findAll()
 * @method PointTransactions[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PointTransactionsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PointTransactions::class);
    }

//    /**
//     * @return PointTransactions[] Returns an array of PointTransactions objects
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

//    public function findOneBySomeField($value): ?PointTransactions
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
