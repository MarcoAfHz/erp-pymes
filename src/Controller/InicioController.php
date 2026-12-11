<?php

namespace App\Controller;

use App\Repository\ClienteRepository;
use App\Repository\MovimientoStockRepository;
use App\Repository\ProductoRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class InicioController extends AbstractController
{
    #[Route('/', name: 'inicio', methods: ['GET'])]
    public function __invoke(
        ClienteRepository $clientes,
        ProductoRepository $productos,
        MovimientoStockRepository $movimientos,
        ClockInterface $reloj,
    ): Response {
        return $this->render('inicio.html.twig', [
            'ahora' => $reloj->now(),
            'clientes_activos' => $clientes->contarActivos(),
            'productos_activos' => $productos->count(['activo' => true]),
            'bajo_minimo_total' => $productos->contarBajoMinimo(),
            'bajo_minimo' => $productos->bajoMinimo(6),
            'valor_inventario' => $productos->valorInventario(),
            'ultimos_movimientos' => $movimientos->ultimos(8),
        ]);
    }
}
