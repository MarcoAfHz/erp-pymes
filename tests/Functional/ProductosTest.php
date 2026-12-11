<?php

namespace App\Tests\Functional;

use App\Entity\MovimientoStock;
use App\Entity\Producto;

class ProductosTest extends ErpTestCase
{
    public function testAlmacenCreaUnProductoConElPrecioEnEuros(): void
    {
        $this->entrarComo('almacen');
        $this->client->request('GET', '/productos/nuevo');
        $this->client->submitForm('Crear producto', [
            'producto[sku]' => 'caf-gra-1k',
            'producto[nombre]' => 'Café en grano 1 kg',
            'producto[precioCentimos]' => '14,50',
            'producto[iva]' => '10',
            'producto[stockMinimo]' => '20',
        ]);

        $producto = $this->em->getRepository(Producto::class)->findOneBy(['sku' => 'CAF-GRA-1K']);
        $this->assertResponseRedirects('/productos/'.$producto->getId());
        $this->assertSame(1450, $producto->getPrecioCentimos());
        $this->assertSame(1595, $producto->getPrecioConIvaCentimos());
    }

    public function testRegistraEntradasYSalidasConSuHistorial(): void
    {
        $producto = $this->crearProducto();
        $usuario = $this->entrarComo('almacen');
        $url = '/productos/'.$producto->getId();

        $this->client->request('GET', $url);
        $this->client->submitForm('Registrar movimiento', ['movimiento_stock[tipo]' => 'entrada', 'movimiento_stock[cantidad]' => '50', 'movimiento_stock[motivo]' => 'Albarán 15']);
        $this->assertResponseRedirects($url);
        $this->client->followRedirect();
        $this->client->submitForm('Registrar movimiento', ['movimiento_stock[tipo]' => 'salida', 'movimiento_stock[cantidad]' => '8']);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Stock actual: 42');
        $this->assertSelectorTextContains('[data-stock]', '42');
        $this->assertCount(2, $this->client->getCrawler()->filter('#tabla-movimientos tbody tr'));

        $movimiento = $this->em->getRepository(MovimientoStock::class)->findOneBy(['tipo' => 'salida']);
        $this->assertSame(-8, $movimiento->getCantidad());
        $this->assertSame(42, $movimiento->getStockResultante());
        $this->assertSame($usuario->getId(), $movimiento->getUsuario()->getId());
    }

    public function testNoDejaElStockEnNegativo(): void
    {
        $producto = $this->crearProducto(stock: 5);
        $this->entrarComo('almacen');

        $this->client->request('GET', '/productos/'.$producto->getId());
        $this->client->submitForm('Registrar movimiento', ['movimiento_stock[tipo]' => 'salida', 'movimiento_stock[cantidad]' => '6']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'No hay stock suficiente de CAF-001: quedan 5 unidades.');
        $this->em->clear();
        $this->assertSame(5, $this->em->find(Producto::class, $producto->getId())->getStock());
        $this->assertSame(1, $this->em->getRepository(MovimientoStock::class)->count([]));
    }

    public function testElAjusteDejaElStockContado(): void
    {
        $producto = $this->crearProducto(stock: 30);
        $this->entrarComo('almacen');

        $this->client->request('GET', '/productos/'.$producto->getId());
        $this->client->submitForm('Registrar movimiento', ['movimiento_stock[tipo]' => 'ajuste', 'movimiento_stock[cantidad]' => '27', 'movimiento_stock[motivo]' => 'Recuento mensual']);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-success', 'Movimiento registrado (-3). Stock actual: 27.');
    }

    public function testVentasVeElStockPeroNoPuedeMoverlo(): void
    {
        $producto = $this->crearProducto(stock: 10);
        $this->entrarComo('ventas');

        $this->client->request('GET', '/productos/'.$producto->getId());
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists('form[name="movimiento_stock"]');

        $this->client->request('POST', '/productos/'.$producto->getId(), ['movimiento_stock' => ['tipo' => 'salida', 'cantidad' => 10]]);
        $this->assertResponseStatusCodeSame(403);
    }

    public function testUnProductoDeBajaNoAdmiteMovimientos(): void
    {
        $producto = $this->crearProducto(activo: false);
        $this->entrarComo('almacen');

        $this->client->request('GET', '/productos/'.$producto->getId());

        $this->assertSelectorNotExists('form[name="movimiento_stock"]');
        $this->assertSelectorExists('a:contains("Editar")');
    }

    public function testElInicioAvisaDeLosProductosBajoMinimo(): void
    {
        $this->crearProducto('CAF-001', stock: 3, minimo: 10);
        $this->crearProducto('CAF-002', stock: 50, minimo: 10);
        $this->entrarComo('ventas');

        $crawler = $this->client->request('GET', '/');

        $this->assertCount(1, $crawler->filter('.lista-alertas li'));
        $this->assertSelectorTextContains('.lista-alertas', 'CAF-001');

        $crawler = $this->client->request('GET', '/productos?bajo=1');
        $this->assertCount(1, $crawler->filter('#tabla-productos tbody tr'));
    }
}
