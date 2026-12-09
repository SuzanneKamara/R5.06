<?php

namespace App\Repository;

use App\Entity\Followed;
use App\Entity\User;
use App\Entity\Wishlist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Followed>
 */
class FollowedRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Followed::class);
    }

    /**
     * @return list<User>
     */
    public function findUsersFollowedBy(User $follower): array
    {
        $entityManager = $this->getEntityManager();
        $relationships = $entityManager->createQueryBuilder()
            ->select('relationship.id')
            ->from(Followed::class, 'relationship')
            ->andWhere('relationship.followed = followed')
            ->andWhere('relationship.follower = :follower');
        $users = $entityManager->createQueryBuilder();

        $query = $users
            ->select('followed')
            ->distinct()
            ->from(User::class, 'followed')
            ->andWhere($users->expr()->exists($relationships->getDQL()))
            ->setParameter('follower', $follower)
            ->orderBy('followed.email', 'ASC')
            ->getQuery();

        /** @var list<User> $result */
        $result = $query->getResult();

        return $result;
    }

    public function areMutualFollowers(User $first, User $second): bool
    {
        if ($first->getId() === $second->getId()) {
            return false;
        }

        return null !== $this->findOneBy(['follower' => $first, 'followed' => $second])
            && null !== $this->findOneBy(['follower' => $second, 'followed' => $first]);
    }

    /**
     * @param list<Wishlist> $wishlists
     *
     * @return list<int>
     */
    public function findFollowedWishlistIdsForUser(User $follower, array $wishlists): array
    {
        $ownerIds = array_values(array_filter(array_map(
            static fn (Wishlist $wishlist): ?int => $wishlist->getUser()?->getId(),
            $wishlists,
        )));
        if ([] === $ownerIds) {
            return [];
        }

        /** @var list<array{followedId: int|string}> $rows */
        $rows = $this->createQueryBuilder('relationship')
            ->select('IDENTITY(relationship.followed) AS followedId')
            ->andWhere('relationship.follower = :follower')
            ->andWhere('relationship.followed IN (:owners)')
            ->setParameter('follower', $follower)
            ->setParameter('owners', $ownerIds)
            ->getQuery()
            ->getScalarResult();

        $followedUserIds = array_map(static fn (array $row): int => (int) $row['followedId'], $rows);

        return array_values(array_map(
            static fn (Wishlist $wishlist): int => (int) $wishlist->getId(),
            array_filter(
                $wishlists,
                static fn (Wishlist $wishlist): bool => in_array($wishlist->getUser()?->getId(), $followedUserIds, true),
            ),
        ));
    }

//    /**
//     * @return Followed[] Returns an array of Followed objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('f')
//            ->andWhere('f.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('f.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Followed
//    {
//        return $this->createQueryBuilder('f')
//            ->andWhere('f.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
