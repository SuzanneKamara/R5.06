<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\User;
use App\Entity\Wishlist;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * @return list<Product>
     */
    public function findForWishlist(Wishlist $wishlist): array
    {
        $query = $this->createQueryBuilder('product')
            ->leftJoin('product.category', 'category')
            ->addSelect('category')
            ->leftJoin('product.image', 'image')
            ->addSelect('image')
            ->andWhere('product.wishlist = :wishlist')
            ->andWhere('product.inactivatedAt IS NULL')
            ->setParameter('wishlist', $wishlist)
            ->orderBy('product.createdAt', 'ASC')
            ->addOrderBy('product.id', 'ASC')
            ->getQuery();

        /** @var list<Product> $products */
        $products = $query->getResult();

        return $products;
    }

    /**
     * @return list<Product>
     */
    public function searchAvailableForUser(User $user, string $term, int $limit = 8): array
    {
        $query = $this->createQueryBuilder('product')
            ->addSelect('wishlist', 'category', 'image', 'owner')
            ->join('product.wishlist', 'wishlist')
            ->join('wishlist.user', 'owner')
            ->leftJoin('product.category', 'category')
            ->leftJoin('product.image', 'image')
            ->andWhere('wishlist.deletedAt IS NULL')
            ->andWhere('product.inactivatedAt IS NULL')
            ->andWhere('owner.desactivatedAt IS NULL')
            ->andWhere('(wishlist.user = :user OR wishlist.visibility = :visibility)')
            ->andWhere('(LOWER(product.name) LIKE :term OR LOWER(product.brand) LIKE :term)')
            ->setParameter('user', $user)
            ->setParameter('visibility', Wishlist::VISIBILITY_EVERYONE)
            ->setParameter('term', '%' . mb_strtolower($term) . '%')
            ->orderBy('product.name', 'ASC')
            ->addOrderBy('product.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery();

        /** @var list<Product> $products */
        $products = $query->getResult();

        return $products;
    }

//    /**
//     * @return Product[] Returns an array of Product objects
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

//    public function findOneBySomeField($value): ?Product
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
