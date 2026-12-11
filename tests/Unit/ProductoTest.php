<?php

namespace App\Tests\Unit;

use App\Entity\Producto;
use PHPUnit\Framework\TestCase;

class ProductoTest extends TestCase
{
    public function testElPrecioConIvaSeRedondeaAlCentimo(): void
    {
        $producto = (new Producto())->setPrecioCentimos(175)->setIva(21);

        // 1,75 € + 21 % = 2,1175 € -> 2,12 €
        $this->assertSame(212, $producto->getPrecioConIvaCentimos());
    }

    public function testNoAdmiteStockNegativo(): void
    {
        $producto = (new Producto())->setSku('CAF-001');
        $producto->aplicarMovimiento(3);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('quedan 3 unidades');
        $producto->aplicarMovimiento(-4);
    }

    public function testEstaBajoMinimoCuandoLlegaAlMinimo(): void
    {
        $producto = (new Producto())->setStockMinimo(5);
        $producto->aplicarMovimiento(5);
        $this->assertTrue($producto->estaBajoMinimo());

        $producto->aplicarMovimiento(1);
        $this->assertFalse($producto->estaBajoMinimo());
    }
}
