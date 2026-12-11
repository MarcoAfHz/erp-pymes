<?php

namespace App\Repository;

use App\Entity\MovimientoStock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MovimientoStock>
 */
class MovimientoStockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MovimientoStock::class);
    }

    /**
     * @return MovimientoStock[]
     */
    public function ultimos(int $limite = 8): array
    {
        // JOIN con producto y usuario para no lanzar una consulta por fila al pintar la tabla.
        return $this->createQueryBuilder('m')
            ->addSelect('p', 'u')
            ->join('m.producto', 'p')
            ->leftJoin('m.usuario', 'u')
            ->orderBy('m.fecha', 'DESC')
            ->addOrderBy('m.id', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }
}
