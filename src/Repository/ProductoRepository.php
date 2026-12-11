<?php

namespace App\Repository;

use App\Entity\Producto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Producto>
 */
class ProductoRepository extends ServiceEntityRepository
{
    public const POR_PAGINA = 15;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Producto::class);
    }

    /**
     * @return Paginator<Producto>
     */
    public function buscar(?string $texto, bool $soloBajoMinimo = false, int $pagina = 1): Paginator
    {
        $qb = $this->createQueryBuilder('p')->orderBy('p.nombre', 'ASC');

        if ($texto = trim((string) $texto)) {
            $qb->andWhere('p.nombre LIKE :texto OR p.sku LIKE :texto')
                ->setParameter('texto', '%'.addcslashes($texto, '%_').'%');
        }

        if ($soloBajoMinimo) {
            $this->filtrarBajoMinimo($qb);
        }

        $qb->setFirstResult(($pagina - 1) * self::POR_PAGINA)->setMaxResults(self::POR_PAGINA);

        return new Paginator($qb);
    }

    /**
     * Productos activos con el stock en el mínimo o por debajo, los más urgentes primero.
     *
     * @return Producto[]
     */
    public function bajoMinimo(int $limite = 5): array
    {
        return $this->filtrarBajoMinimo($this->createQueryBuilder('p'))
            ->orderBy('p.stock - p.stockMinimo', 'ASC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    public function contarBajoMinimo(): int
    {
        return (int) $this->filtrarBajoMinimo($this->createQueryBuilder('p'))
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    // Valor del inventario a precio de coste sin IVA, en céntimos.
    public function valorInventario(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.stock * p.precioCentimos), 0)')
            ->where('p.activo = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function filtrarBajoMinimo(QueryBuilder $qb): QueryBuilder
    {
        return $qb->andWhere('p.activo = true')->andWhere('p.stock <= p.stockMinimo');
    }
}
