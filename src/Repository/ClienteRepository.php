<?php

namespace App\Repository;

use App\Entity\Cliente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Cliente>
 */
class ClienteRepository extends ServiceEntityRepository
{
    public const POR_PAGINA = 15;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cliente::class);
    }

    /**
     * Busca por nombre, NIF, email o ciudad. Devuelve un Paginator para no cargar toda la tabla.
     *
     * @return Paginator<Cliente>
     */
    public function buscar(?string $texto, int $pagina = 1): Paginator
    {
        $qb = $this->createQueryBuilder('c')->orderBy('c.nombre', 'ASC');

        if ($texto = trim((string) $texto)) {
            $qb->andWhere('c.nombre LIKE :texto OR c.nif LIKE :texto OR c.email LIKE :texto OR c.ciudad LIKE :texto')
                ->setParameter('texto', '%'.addcslashes($texto, '%_').'%');
        }

        $qb->setFirstResult(($pagina - 1) * self::POR_PAGINA)->setMaxResults(self::POR_PAGINA);

        return new Paginator($qb);
    }

    public function contarActivos(): int
    {
        return $this->count(['activo' => true]);
    }
}
