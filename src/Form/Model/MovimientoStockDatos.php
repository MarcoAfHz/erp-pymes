<?php

namespace App\Form\Model;

use App\Entity\MovimientoStock;
use Symfony\Component\Validator\Constraints as Assert;

// Datos del formulario de movimiento. No es una entidad: el movimiento lo crea StockService.
class MovimientoStockDatos
{
    #[Assert\Choice(choices: MovimientoStock::TIPOS)]
    public string $tipo = MovimientoStock::ENTRADA;

    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    #[Assert\LessThanOrEqual(100000)]
    public ?int $cantidad = null;

    #[Assert\Length(max: 255)]
    public ?string $motivo = null;
}
