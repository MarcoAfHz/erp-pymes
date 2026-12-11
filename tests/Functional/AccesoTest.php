<?php

namespace App\Tests\Functional;

class AccesoTest extends ErpTestCase
{
    public function testSinSesionRedirigeAlLogin(): void
    {
        $this->client->request('GET', '/clientes');

        $this->assertResponseRedirects('/login');
    }

    public function testIniciaSesionConEmailYContrasena(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Entrar', ['_username' => 'VENTAS@test.com', '_password' => 'secreto123']);

        $this->assertResponseRedirects('/');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'Ventas');
    }

    public function testContrasenaIncorrecta(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Entrar', ['_username' => 'ventas@test.com', '_password' => 'mal']);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-danger', 'Credenciales no válidas');
    }

    public function testLaGestionDeUsuariosEsSoloParaAdministracion(): void
    {
        $this->entrarComo('ventas');
        $this->client->request('GET', '/usuarios');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdministracionCreaUnUsuarioQuePuedeEntrar(): void
    {
        $this->entrarComo('admin');
        $this->client->request('GET', '/usuarios');
        $this->client->submitForm('Crear usuario', [
            'usuario[nombre]' => 'Nuevo Comercial',
            'usuario[email]' => 'comercial@test.com',
            'usuario[roles]' => 'ROLE_VENTAS',
            'usuario[password]' => 'claveSegura1',
        ]);
        $this->assertResponseRedirects('/usuarios');

        $this->client->request('GET', '/logout');
        $this->client->request('GET', '/login');
        $this->client->submitForm('Entrar', ['_username' => 'comercial@test.com', '_password' => 'claveSegura1']);
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.usuario-datos', 'Ventas');
    }
}
