<?php

namespace App\Entity;

use App\Repository\ProductoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductoRepository::class)]
#[UniqueEntity('sku', message: 'Ya hay un producto con esta referencia.')]
class Producto
{
    public const TIPOS_IVA = ['General (21 %)' => 21, 'Reducido (10 %)' => 10, 'Superreducido (4 %)' => 4];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Referencia interna del producto (SKU).
    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[A-Z0-9-]{3,30}$/', message: 'Usa de 3 a 30 letras mayúsculas, números o guiones.')]
    private string $sku = '';

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private string $nombre = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $descripcion = null;

    // Precio sin IVA en céntimos: con enteros no hay errores de redondeo de los float.
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $precioCentimos = 0;

    #[ORM\Column]
    #[Assert\Choice(choices: self::TIPOS_IVA)]
    private int $iva = 21;

    // Solo lo cambia StockService a través de movimientos; por eso no tiene setter público.
    #[ORM\Column]
    private int $stock = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $stockMinimo = 0;

    #[ORM\Column]
    private bool $activo = true;

    /** @var Collection<int, MovimientoStock> */
    #[ORM\OneToMany(targetEntity: MovimientoStock::class, mappedBy: 'producto')]
    #[ORM\OrderBy(['fecha' => 'DESC', 'id' => 'DESC'])]
    private Collection $movimientos;

    public function __construct()
    {
        $this->movimientos = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(?string $sku): static
    {
        $this->sku = strtoupper(trim((string) $sku));

        return $this;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(?string $nombre): static
    {
        $this->nombre = trim((string) $nombre);

        return $this;
    }

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    public function setDescripcion(?string $descripcion): static
    {
        $this->descripcion = $descripcion;

        return $this;
    }

    public function getPrecioCentimos(): int
    {
        return $this->precioCentimos;
    }

    public function setPrecioCentimos(?int $precioCentimos): static
    {
        $this->precioCentimos = (int) $precioCentimos;

        return $this;
    }

    public function getPrecioConIvaCentimos(): int
    {
        return (int) round($this->precioCentimos * (100 + $this->iva) / 100);
    }

    public function getIva(): int
    {
        return $this->iva;
    }

    public function setIva(int $iva): static
    {
        $this->iva = $iva;

        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    /**
     * @internal Usar StockService::registrar(), que guarda también el movimiento.
     */
    public function aplicarMovimiento(int $cantidad): void
    {
        if ($this->stock + $cantidad < 0) {
            throw new \DomainException(sprintf('No hay stock suficiente de %s: quedan %d unidades.', $this->sku, $this->stock));
        }

        $this->stock += $cantidad;
    }

    public function getStockMinimo(): int
    {
        return $this->stockMinimo;
    }

    public function setStockMinimo(?int $stockMinimo): static
    {
        $this->stockMinimo = (int) $stockMinimo;

        return $this;
    }

    public function estaBajoMinimo(): bool
    {
        return $this->stock <= $this->stockMinimo;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): static
    {
        $this->activo = $activo;

        return $this;
    }

    /** @return Collection<int, MovimientoStock> */
    public function getMovimientos(): Collection
    {
        return $this->movimientos;
    }
}
