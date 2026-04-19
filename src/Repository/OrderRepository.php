<?php
// src/Repository/OrderRepository.php
namespace App\Repository;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('o')
            ->where('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()->getResult();
    }

    public function findOneByReference(string $ref): ?Order
    {
        return $this->findOneBy(['reference' => $ref]);
    }

    public function findByStripeIntentId(string $id): ?Order
    {
        return $this->findOneBy(['stripePaymentIntentId' => $id]);
    }
}
