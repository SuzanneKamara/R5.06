<?php

namespace App\Repository;

use App\Entity\Saved;
use App\Entity\User;
use App\Entity\Wishlist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Saved>
 */
class SavedRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Saved::class);
    }

    /**
     * @return list<Wishlist>
     */
    public function findActiveWishlistsForUser(User $user): array
    {
        $entityManager = $this->getEntityManager();
        $savedWishlists = $entityManager->createQueryBuilder()
            ->select('saved.id')
            ->from(Saved::class, 'saved')
            ->andWhere('saved.wishlist = wishlist')
            ->andWhere('saved.user = :user');
        $wishlists = $entityManager->createQueryBuilder();

        $query = $wishlists
            ->select('wishlist')
            ->distinct()
            ->from(Wishlist::class, 'wishlist')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere($wishlists->expr()->exists($savedWishlists->getDQL()))
            ->setParameter('user', $user)
            ->getQuery();

        /** @var list<Wishlist> $result */
        $result = $query->getResult();

        return $result;
    }

    /**
     * @param list<Wishlist> $wishlists
     *
     * @return list<int>
     */
    public function findWishlistIdsForUser(User $user, array $wishlists): array
    {
        $ids = array_values(array_filter(array_map(
            static fn (Wishlist $wishlist): ?int => $wishlist->getId(),
            $wishlists,
        )));
        if ([] === $ids) {
            return [];
        }

        /** @var list<array{wishlistId: int|string}> $rows */
        $rows = $this->createQueryBuilder('saved')
            ->select('IDENTITY(saved.wishlist) AS wishlistId')
            ->andWhere('saved.user = :user')
            ->andWhere('saved.wishlist IN (:wishlists)')
            ->setParameter('user', $user)
            ->setParameter('wishlists', $ids)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['wishlistId'], $rows);
    }

//    /**
//     * @return Saved[] Returns an array of Saved objects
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

//    public function findOneBySomeField($value): ?Saved
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
