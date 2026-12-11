<?php

namespace App\Tests\Functional;

use App\Entity\Producto;
use App\Entity\Usuario;
use App\Entity\MovimientoStock;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base de los tests funcionales: esquema limpio en cada test y un usuario por rol.
 */
abstract class ErpTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $schema = new SchemaTool($this->em);
        $schema->dropDatabase();
        $schema->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        foreach (['admin' => 'ROLE_ADMIN', 'ventas' => 'ROLE_VENTAS', 'almacen' => 'ROLE_ALMACEN'] as $nombre => $rol) {
            $usuario = (new Usuario())->setEmail($nombre.'@test.com')->setNombre(ucfirst($nombre).' Prueba')->setRoles([$rol]);
            $usuario->setPassword(static::getContainer()->get('security.user_password_hasher')->hashPassword($usuario, 'secreto123'));
            $this->em->persist($usuario);
        }
        $this->em->flush();
    }

    protected function entrarComo(string $nombre): Usuario
    {
        $usuario = $this->em->getRepository(Usuario::class)->findOneBy(['email' => $nombre.'@test.com']);
        $this->client->loginUser($usuario);

        return $usuario;
    }

    protected function crearProducto(string $sku = 'CAF-001', int $stock = 0, int $minimo = 5, bool $activo = true): Producto
    {
        $producto = (new Producto())->setSku($sku)->setNombre('Café '.$sku)->setPrecioCentimos(1000)->setStockMinimo($minimo)->setActivo($activo);
        $this->em->persist($producto);
        $this->em->flush();

        if ($stock > 0) {
            static::getContainer()->get(StockService::class)->registrar($producto, MovimientoStock::ENTRADA, $stock, 'Inicial', null);
        }

        return $producto;
    }
}
