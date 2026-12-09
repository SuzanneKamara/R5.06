<?php

namespace App\Repository;

use App\Entity\Wishlist;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<User>
     */
    public function findPublicSearchMatches(string $term, int $limit): array
    {
        $publicWishlists = $this->getEntityManager()->createQueryBuilder()
            ->select('publicWishlist.id')
            ->from(Wishlist::class, 'publicWishlist')
            ->andWhere('publicWishlist.user = u')
            ->andWhere('publicWishlist.deletedAt IS NULL')
            ->andWhere('publicWishlist.visibility = :visibility');

        $query = $this->createQueryBuilder('u')
            ->andWhere('u.desactivatedAt IS NULL')
            ->andWhere('LOWER(u.email) LIKE :term')
            ->andWhere($this->getEntityManager()->createQueryBuilder()->expr()->exists($publicWishlists->getDQL()))
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->setParameter('term', '%' . mb_strtolower($term) . '%')
            ->orderBy('u.email', 'ASC')
            ->setMaxResults($limit)
            ->getQuery();

        /** @var list<User> $users */
        $users = $query->getResult();

        return $users;
    }

    public function findActivePublicProfileById(int $id): ?User
    {
        $query = $this->createQueryBuilder('u')
            ->andWhere('u.id = :id')
            ->andWhere('u.desactivatedAt IS NULL')
            ->setParameter('id', $id)
            ->getQuery();

        /** @var User|null $user */
        $user = $query->getOneOrNullResult();

        return $user;
    }

//    /**
//     * @return User[] Returns an array of User objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('u')
//            ->andWhere('u.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('u.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?User
//    {
//        return $this->createQueryBuilder('u')
//            ->andWhere('u.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
