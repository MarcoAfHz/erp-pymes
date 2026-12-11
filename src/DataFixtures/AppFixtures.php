<?php

namespace App\DataFixtures;

use App\Entity\Cliente;
use App\Entity\MovimientoStock;
use App\Entity\Producto;
use App\Entity\Usuario;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Psr\Clock\ClockInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Datos de demostración: una distribuidora de suministros para hostelería.
 * Se cargan con: php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    // Contraseña de los usuarios de demostración (solo para el entorno local).
    public const PASSWORD_DEMO = 'demo1234';

    private const USUARIOS = [
        ['admin@gestiona.test', 'Elena Martín', 'ROLE_ADMIN'],
        ['ventas@gestiona.test', 'Pablo Serrano', 'ROLE_VENTAS'],
        ['almacen@gestiona.test', 'Rosa Gil', 'ROLE_ALMACEN'],
    ];

    private const CLIENTES = [
        ['Cafetería La Plaza S.L.', 'B18456723', 'pedidos@laplaza.test', '958 214 567', 'Granada'],
        ['Hotel Alhambra Palace', 'A18003421', 'compras@alhambrapalace.test', '958 221 468', 'Granada'],
        ['Restaurante El Puerto', 'B29874512', 'elpuerto@restaurante.test', '952 334 120', 'Málaga'],
        ['Bar Los Arcos', 'B41236587', null, '954 562 301', 'Sevilla'],
        ['Catering Sabores del Sur S.L.', 'B14785236', 'info@saboresdelsur.test', '957 412 369', 'Córdoba'],
        ['Hostal Sierra Nevada', 'B18963254', 'reservas@hostalsierra.test', '958 480 112', 'Monachil'],
        ['Panadería Hermanos Ruiz', 'B23654789', 'hermanosruiz@pan.test', '953 245 678', 'Jaén'],
        ['Gastrobar La Esquina', 'B04569871', 'laesquina@gastro.test', null, 'Almería'],
        ['Heladería Valenciana', 'B46123987', 'hola@heladeria.test', '963 554 210', 'Valencia'],
        ['Cafés y Tés Madrid S.L.', 'B87456321', 'administracion@cafesmadrid.test', '914 556 789', 'Madrid'],
        ['Chiringuito Playa Dorada', 'B29321654', null, '952 778 990', 'Marbella'],
        ['Residencia Santa Ana', 'G18741236', 'cocina@santaana.test', '958 123 456', 'Granada'],
    ];

    // sku, nombre, precio en céntimos, IVA, stock mínimo
    private const PRODUCTOS = [
        ['CAF-GRA-1K', 'Café en grano natural 1 kg', 1450, 10, 40],
        ['CAF-DES-500', 'Café descafeinado molido 500 g', 890, 10, 20],
        ['LEC-ENT-6L', 'Leche entera brik 6 × 1 L', 690, 4, 30],
        ['LEC-AVE-1L', 'Bebida de avena 1 L', 210, 10, 24],
        ['AZU-SOB-1000', 'Azúcar en sobres (1.000 uds.)', 1890, 10, 10],
        ['VAS-CAR-8OZ', 'Vaso de cartón 8 oz (50 uds.)', 420, 21, 60],
        ['TAP-VAS-8OZ', 'Tapa para vaso 8 oz (100 uds.)', 380, 21, 40],
        ['SER-PAP-2C', 'Servilleta de papel 2 capas (100 uds.)', 175, 21, 80],
        ['ZUM-NAR-1L', 'Zumo de naranja natural 1 L', 320, 10, 30],
        ['TE-VER-100', 'Té verde en bolsitas (100 uds.)', 980, 10, 10],
        ['CHO-POL-1K', 'Chocolate a la taza en polvo 1 kg', 760, 10, 12],
        ['DET-LAV-5L', 'Detergente lavavajillas 5 L', 1290, 21, 8],
        ['GUA-NIT-100', 'Guantes de nitrilo talla M (100 uds.)', 650, 21, 15],
        ['BOL-KRA-250', 'Bolsa kraft con asa (250 uds.)', 2450, 21, 6],
    ];

    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private ClockInterface $reloj,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        mt_srand(2026);
        $usuarios = [];

        foreach (self::USUARIOS as [$email, $nombre, $rol]) {
            $usuario = (new Usuario())->setEmail($email)->setNombre($nombre)->setRoles([$rol]);
            $usuario->setPassword($this->hasher->hashPassword($usuario, self::PASSWORD_DEMO));
            $manager->persist($usuario);
            $usuarios[$rol] = $usuario;
        }

        foreach (self::CLIENTES as $i => [$nombre, $nif, $email, $telefono, $ciudad]) {
            $manager->persist((new Cliente())
                ->setNombre($nombre)
                ->setNif($nif)
                ->setEmail($email)
                ->setTelefono($telefono)
                ->setCiudad($ciudad)
                ->setDireccion(sprintf('Calle Mayor, %d', 3 + $i * 7))
                ->setActivo(10 !== $i));
        }

        // Un mes de movimientos: entrada inicial y después salidas y reposiciones.
        $inicio = $this->reloj->now()->modify('-30 days')->setTime(8, 0);
        foreach (self::PRODUCTOS as $i => [$sku, $nombre, $precio, $iva, $minimo]) {
            $producto = (new Producto())
                ->setSku($sku)
                ->setNombre($nombre)
                ->setPrecioCentimos($precio)
                ->setIva($iva)
                ->setStockMinimo($minimo);
            $manager->persist($producto);

            $this->movimiento($manager, $producto, MovimientoStock::ENTRADA, $minimo * 4, 'Stock inicial', $usuarios['ROLE_ALMACEN'], $inicio);

            for ($dia = 2; $dia <= 29; $dia += mt_rand(2, 4)) {
                $fecha = $inicio->modify(sprintf('+%d days +%d minutes', $dia, mt_rand(0, 540)));
                $salida = min($producto->getStock(), mt_rand(1, (int) ceil($minimo * .9)));

                if ($salida > 0) {
                    $this->movimiento($manager, $producto, MovimientoStock::SALIDA, -$salida, sprintf('Pedido %s', $this->cliente($dia + $i)), $usuarios['ROLE_VENTAS'], $fecha);
                }

                // Se repone cuando baja del mínimo, salvo en los tres últimos productos de la lista
                // para que el panel muestre alertas.
                if ($producto->estaBajoMinimo() && $i < count(self::PRODUCTOS) - 3 && $dia < 25) {
                    $this->movimiento($manager, $producto, MovimientoStock::ENTRADA, $minimo * 3, sprintf('Albarán proveedor A-%04d', 120 + $dia * 3 + $i), $usuarios['ROLE_ALMACEN'], $fecha->modify('+2 hours'));
                }
            }
        }

        $manager->flush();
    }

    private function movimiento(ObjectManager $manager, Producto $producto, string $tipo, int $cantidad, string $motivo, Usuario $usuario, \DateTimeImmutable $fecha): void
    {
        $producto->aplicarMovimiento($cantidad);
        $manager->persist(new MovimientoStock($producto, $tipo, $cantidad, $producto->getStock(), $motivo, $usuario, $fecha));
    }

    private function cliente(int $indice): string
    {
        return self::CLIENTES[$indice % count(self::CLIENTES)][0];
    }
}
