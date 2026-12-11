<?php

namespace App\Tests\Functional;

use App\Entity\Cliente;

class ClientesTest extends ErpTestCase
{
    private function crearCliente(string $nombre = 'Bar Central', string $nif = 'B12345678'): Cliente
    {
        $cliente = (new Cliente())->setNombre($nombre)->setNif($nif);
        $this->em->persist($cliente);
        $this->em->flush();

        return $cliente;
    }

    public function testVentasDaDeAltaUnCliente(): void
    {
        $this->entrarComo('ventas');
        $this->client->request('GET', '/clientes/nuevo');
        $this->client->submitForm('Crear cliente', [
            'cliente[nombre]' => 'Cafetería La Plaza',
            'cliente[nif]' => 'b-1234 5678',
            'cliente[email]' => 'Pedidos@LaPlaza.com',
        ]);

        $this->assertResponseRedirects('/clientes');
        $cliente = $this->em->getRepository(Cliente::class)->findOneBy([]);
        $this->assertSame('B12345678', $cliente->getNif());
        $this->assertSame('pedidos@laplaza.com', $cliente->getEmail());
    }

    public function testValidaElNifYQueNoSeRepita(): void
    {
        $this->crearCliente();
        $this->entrarComo('ventas');
        $this->client->request('GET', '/clientes/nuevo');

        $this->client->submitForm('Crear cliente', ['cliente[nombre]' => 'Otro', 'cliente[nif]' => '123']);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('form', 'El NIF debe tener 9 caracteres');

        $this->client->submitForm('Crear cliente', ['cliente[nombre]' => 'Otro', 'cliente[nif]' => 'B12345678']);
        $this->assertSelectorTextContains('form', 'Ya hay un cliente con este NIF');
    }

    public function testBuscaPorNombreONif(): void
    {
        $this->crearCliente('Bar Central', 'B11111111');
        $this->crearCliente('Hotel Mirador', 'B22222222');
        $this->entrarComo('ventas');

        $crawler = $this->client->request('GET', '/clientes?q=2222');

        $this->assertCount(1, $crawler->filter('#tabla-clientes tbody tr'));
        $this->assertSelectorTextContains('#tabla-clientes', 'Hotel Mirador');
    }

    public function testAlmacenNoPuedeCrearNiEditarClientes(): void
    {
        $cliente = $this->crearCliente();
        $this->entrarComo('almacen');

        $this->client->request('GET', '/clientes/nuevo');
        $this->assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/clientes/'.$cliente->getId().'/editar');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testSoloAdministracionPuedeBorrar(): void
    {
        $cliente = $this->crearCliente();
        $id = $cliente->getId();

        // Ventas edita, pero no ve el botón de borrar ni puede forzar la petición.
        $this->entrarComo('ventas');
        $this->client->request('GET', '/clientes/'.$id.'/editar');
        $this->assertSelectorNotExists('button:contains("Eliminar cliente")');
        $this->client->request('POST', '/clientes/'.$id.'/borrar');
        $this->assertResponseStatusCodeSame(403);

        $this->entrarComo('admin');
        $this->client->request('GET', '/clientes/'.$id.'/editar');
        $this->client->submitForm('Eliminar cliente');

        $this->assertResponseRedirects('/clientes');
        $this->em->clear();
        $this->assertNull($this->em->find(Cliente::class, $id));
    }
}
