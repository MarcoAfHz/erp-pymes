<?php

namespace App\Service;

use App\Entity\MovimientoStock;
use App\Entity\Producto;
use App\Entity\Usuario;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Único punto por el que cambia el stock de un producto.
 *
 * Cada cambio se guarda como un MovimientoStock en la misma transacción que actualiza
 * el producto: o se guardan los dos o ninguno.
 */
class StockService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $reloj,
    ) {
    }

    /**
     * @param int $cantidad Unidades que entran o salen. En un ajuste, el stock contado en el almacén.
     *
     * @throws \DomainException si la salida deja el stock en negativo
     */
    public function registrar(Producto $producto, string $tipo, int $cantidad, ?string $motivo, ?Usuario $usuario): MovimientoStock
    {
        if ($cantidad < 0 || (MovimientoStock::AJUSTE !== $tipo && 0 === $cantidad)) {
            throw new \DomainException('La cantidad tiene que ser mayor que cero.');
        }

        // Transacción a mano en vez de wrapInTransaction(): esa cierra el EntityManager si hay una
        // excepción, y aquí "no hay stock" es un error normal que se enseña en el formulario.
        $conexion = $this->em->getConnection();
        $conexion->beginTransaction();

        try {
            // Se vuelve a leer el producto bloqueando su fila (SELECT ... FOR UPDATE). Si dos
            // personas mueven el mismo producto a la vez, la segunda espera a que acabe la primera
            // y trabaja con el stock ya actualizado.
            $this->em->refresh($producto, LockMode::PESSIMISTIC_WRITE);

            $variacion = match ($tipo) {
                MovimientoStock::ENTRADA => $cantidad,
                MovimientoStock::SALIDA => -$cantidad,
                MovimientoStock::AJUSTE => $cantidad - $producto->getStock(),
                default => throw new \InvalidArgumentException(sprintf('Tipo de movimiento desconocido: %s', $tipo)),
            };

            $producto->aplicarMovimiento($variacion);

            $movimiento = new MovimientoStock(
                $producto,
                $tipo,
                $variacion,
                $producto->getStock(),
                $motivo ? trim($motivo) : null,
                $usuario,
                $this->reloj->now(),
            );
            $this->em->persist($movimiento);
            $this->em->flush();
            $conexion->commit();
        } catch (\Throwable $e) {
            $conexion->rollBack();

            throw $e;
        }

        return $movimiento;
    }
}
