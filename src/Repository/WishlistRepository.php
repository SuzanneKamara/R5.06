<?php

namespace App\Repository;

use App\Entity\Followed;
use App\Entity\User;
use App\Entity\Wishlist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Wishlist>
 */
class WishlistRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Wishlist::class);
    }

//    /**
//     * @return Wishlist[] Returns an array of Wishlist objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('w.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

    public function findOneById(int $id): ?Wishlist
    {
        $query = $this->createQueryBuilder('w')
            ->andWhere('w.id = :val')
            ->setParameter('val', $id)
            ->getQuery();

        /** @var Wishlist|null $wishlist */
        $wishlist = $query->getOneOrNullResult();

        return $wishlist;
    }

    /**
     * @return list<Wishlist>
     */
    public function findPublicFeedPage(int $offset, int $limit, int $seed, ?User $viewer = null): array
    {
        $query = $this->createQueryBuilder('wishlist')
            ->addSelect('owner', 'cover')
            ->join('wishlist.user', 'owner')
            ->leftJoin('wishlist.image', 'cover')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('wishlist.visibility = :visibility')
            ->andWhere('owner.desactivatedAt IS NULL')
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if (null !== $viewer) {
            $following = $this->getEntityManager()->createQueryBuilder()
                ->select('relationship.id')
                ->from(Followed::class, 'relationship')
                ->andWhere('relationship.followed = owner')
                ->andWhere('relationship.follower = :viewer');

            $query
                ->addSelect(sprintf(
                    'CASE WHEN EXISTS (%s) THEN 0 ELSE 1 END AS HIDDEN followedPriority',
                    $following->getDQL(),
                ))
                ->setParameter('viewer', $viewer)
                ->orderBy('followedPriority', 'ASC');
        }

        $query = $query
            ->addSelect('MOD(wishlist.id * :seed, 2147483647) AS HIDDEN randomOrder')
            ->setParameter('seed', $seed)
            ->addOrderBy('randomOrder', 'ASC')
            ->addOrderBy('wishlist.id', 'ASC')
            ->getQuery();

        /** @var list<Wishlist> $wishlists */
        $wishlists = $query->getResult();

        return $wishlists;
    }

    /**
     * @return list<Wishlist>
     */
    public function findPublicSearchPage(string $term, int $offset, int $limit): array
    {
        $query = $this->createQueryBuilder('wishlist')
            ->addSelect('owner', 'cover')
            ->join('wishlist.user', 'owner')
            ->leftJoin('wishlist.image', 'cover')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('wishlist.visibility = :visibility')
            ->andWhere('owner.desactivatedAt IS NULL')
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE);

        if ('' !== $term) {
            $query
                ->andWhere(
                    'LOWER(wishlist.name) LIKE :term'
                    . ' OR LOWER(wishlist.description) LIKE :term'
                    . ' OR LOWER(owner.email) LIKE :term',
                )
                ->setParameter('term', '%' . mb_strtolower($term) . '%');
        }

        $query = $query
            ->orderBy('wishlist.name', 'ASC')
            ->addOrderBy('wishlist.id', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery();

        /** @var list<Wishlist> $wishlists */
        $wishlists = $query->getResult();

        return $wishlists;
    }

    /**
     * @return list<Wishlist>
     */
    public function findPublicSearchMatches(string $term, int $limit): array
    {
        $query = $this->createQueryBuilder('wishlist')
            ->addSelect('owner')
            ->join('wishlist.user', 'owner')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('wishlist.visibility = :visibility')
            ->andWhere('owner.desactivatedAt IS NULL')
            ->andWhere('LOWER(wishlist.name) LIKE :term OR LOWER(wishlist.description) LIKE :term')
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->setParameter('term', '%' . mb_strtolower($term) . '%')
            ->orderBy('wishlist.name', 'ASC')
            ->addOrderBy('wishlist.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery();

        /** @var list<Wishlist> $wishlists */
        $wishlists = $query->getResult();

        return $wishlists;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<Wishlist>
     */
    public function findPublicWishlistsByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $query = $this->createQueryBuilder('wishlist')
            ->andWhere('wishlist.id IN (:ids)')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('wishlist.visibility = :visibility')
            ->setParameter('ids', $ids)
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->getQuery();

        /** @var list<Wishlist> $wishlists */
        $wishlists = $query->getResult();

        return $wishlists;
    }

    /**
     * @return list<Wishlist>
     */
    public function findPublicWishlistsForUser(User $user, ?int $limit = null): array
    {
        $query = $this->createQueryBuilder('wishlist')
            ->leftJoin('wishlist.image', 'cover')
            ->addSelect('cover')
            ->andWhere('wishlist.user = :user')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('wishlist.visibility = :visibility')
            ->setParameter('user', $user)
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->orderBy('wishlist.id', 'DESC');

        if (null !== $limit) {
            $query->setMaxResults($limit);
        }

        $query = $query->getQuery();

        /** @var list<Wishlist> $wishlists */
        $wishlists = $query->getResult();

        return $wishlists;
    }

    public function countPublicWishlistsForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('wishlist')
            ->select('COUNT(wishlist.id)')
            ->andWhere('wishlist.user = :user')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('wishlist.visibility = :visibility')
            ->setParameter('user', $user)
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Wishlist>
     */
    public function findWishlistsForUser(User $user, ?int $limit = null): array
    {
        $query = $this->createQueryBuilder('wishlist')
            ->leftJoin('wishlist.image', 'cover')
            ->addSelect('cover')
            ->andWhere('wishlist.user = :user')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->setParameter('user', $user)
            ->orderBy('wishlist.id', 'DESC');

        if (null !== $limit) {
            $query->setMaxResults($limit);
        }

        $query = $query->getQuery();

        /** @var list<Wishlist> $wishlists */
        $wishlists = $query->getResult();

        return $wishlists;
    }

    public function countWishlistsForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('wishlist')
            ->select('COUNT(wishlist.id)')
            ->andWhere('wishlist.user = :user')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
