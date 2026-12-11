<?php

namespace App\Entity;

use App\Repository\MovimientoStockRepository;
use Doctrine\ORM\Mapping as ORM;

// Cada cambio de stock queda registrado: así se puede saber quién, cuándo y por qué.
#[ORM\Entity(repositoryClass: MovimientoStockRepository::class)]
#[ORM\Index(columns: ['fecha'])]
class MovimientoStock
{
    public const ENTRADA = 'entrada';
    public const SALIDA = 'salida';
    public const AJUSTE = 'ajuste';

    public const TIPOS = ['Entrada de mercancía' => self::ENTRADA, 'Salida' => self::SALIDA, 'Ajuste de inventario' => self::AJUSTE];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private \DateTimeImmutable $fecha;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'movimientos')]
        #[ORM\JoinColumn(nullable: false)]
        private Producto $producto,

        #[ORM\Column(length: 20)]
        private string $tipo,

        // Positiva si entra mercancía, negativa si sale.
        #[ORM\Column]
        private int $cantidad,

        // Stock que quedó después del movimiento, útil para revisar el historial.
        #[ORM\Column]
        private int $stockResultante,

        #[ORM\Column(length: 255, nullable: true)]
        private ?string $motivo,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
        private ?Usuario $usuario,

        \DateTimeImmutable $fecha,
    ) {
        $this->fecha = $fecha;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProducto(): Producto
    {
        return $this->producto;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function getTipoTexto(): string
    {
        return array_search($this->tipo, self::TIPOS, true) ?: $this->tipo;
    }

    public function getCantidad(): int
    {
        return $this->cantidad;
    }

    public function getStockResultante(): int
    {
        return $this->stockResultante;
    }

    public function getMotivo(): ?string
    {
        return $this->motivo;
    }

    public function getUsuario(): ?Usuario
    {
        return $this->usuario;
    }

    public function getFecha(): \DateTimeImmutable
    {
        return $this->fecha;
    }
}
