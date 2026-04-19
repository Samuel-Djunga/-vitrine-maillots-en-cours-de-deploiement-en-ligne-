<?php
// src/Repository/ProductRepository.php
namespace App\Repository;

use App\Entity\Product;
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

    /** Produits vedettes pour le carousel */
    public function findFeatured(int $limit = 12): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.isFeatured = true')
            ->andWhere('p.isActive = true')
            ->andWhere('p.stock > 0')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    /** Produits par catégorie slug */
    public function findByCategory(string $slug, int $limit = 50): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->where('c.slug = :slug')
            ->andWhere('p.isActive = true')
            ->setParameter('slug', $slug)
            ->orderBy('p.isFeatured', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    /** Produits par type de catégorie (maillots, shorts, accessoires) */
    public function findByType(string $type, int $limit = 20): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->where('c.type = :type')
            ->andWhere('p.isActive = true')
            ->setParameter('type', $type)
            ->orderBy('p.isFeatured', 'DESC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    /** Produits par club ou nation */
    public function findByClub(string $clubName, int $limit = 20): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.clubName = :name')
            ->andWhere('p.isActive = true')
            ->setParameter('name', $clubName)
            ->orderBy('p.category', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    /** Recherche textuelle */
    public function search(string $q, int $limit = 30): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->where('p.name LIKE :q OR p.clubName LIKE :q OR c.name LIKE :q')
            ->andWhere('p.isActive = true')
            ->setParameter('q', '%' . $q . '%')
            ->orderBy('p.isFeatured', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    /** Accessoires pour carousel */
    public function findAccessoires(int $limit = 12): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->where('c.type = :type')
            ->andWhere('p.isActive = true')
            ->setParameter('type', 'accessoires')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }
}
