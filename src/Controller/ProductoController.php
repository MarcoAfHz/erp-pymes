<?php

namespace App\Controller;

use App\Entity\Producto;
use App\Entity\Usuario;
use App\Form\Model\MovimientoStockDatos;
use App\Form\MovimientoStockType;
use App\Form\ProductoType;
use App\Repository\ProductoRepository;
use App\Security\ProductoVoter;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/productos')]
class ProductoController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'productos', methods: ['GET'])]
    public function listado(
        ProductoRepository $productos,
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] bool $bajo = false,
        #[MapQueryParameter] int $pagina = 1,
    ): Response {
        $pagina = max(1, $pagina);
        $resultado = $productos->buscar($q, $bajo, $pagina);

        return $this->render('producto/listado.html.twig', [
            'productos' => $resultado,
            'q' => $q,
            'bajo' => $bajo,
            'pagina' => $pagina,
            'paginas' => max(1, (int) ceil(count($resultado) / ProductoRepository::POR_PAGINA)),
        ]);
    }

    #[Route('/nuevo', name: 'producto_nuevo', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ALMACEN')]
    public function nuevo(Request $request): Response
    {
        $producto = new Producto();
        $form = $this->createForm(ProductoType::class, $producto)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($producto);
            $this->em->flush();
            $this->addFlash('success', sprintf('Producto %s creado. Registra ahora su stock inicial.', $producto->getSku()));

            return $this->redirectToRoute('producto', ['id' => $producto->getId()]);
        }

        return $this->render('producto/formulario.html.twig', ['form' => $form, 'producto' => null]);
    }

    // Ficha del producto con su historial y el formulario para mover stock.
    #[Route('/{id<\d+>}', name: 'producto', methods: ['GET', 'POST'])]
    public function ficha(Producto $producto, Request $request, StockService $stock): Response
    {
        $form = $this->createForm(MovimientoStockType::class, new MovimientoStockDatos(), [
            'action' => $this->generateUrl('producto', ['id' => $producto->getId()]),
        ])->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->denyAccessUnlessGranted(ProductoVoter::MOVER_STOCK, $producto);

            if ($form->isValid()) {
                $datos = $form->getData();
                $usuario = $this->getUser();

                try {
                    $movimiento = $stock->registrar($producto, $datos->tipo, (int) $datos->cantidad, $datos->motivo, $usuario instanceof Usuario ? $usuario : null);
                    $this->addFlash('success', sprintf('Movimiento registrado (%+d). Stock actual: %d.', $movimiento->getCantidad(), $producto->getStock()));

                    return $this->redirectToRoute('producto', ['id' => $producto->getId()]);
                } catch (\DomainException $e) {
                    $form->get('cantidad')->addError(new FormError($e->getMessage()));
                }
            }
        }

        return $this->render('producto/ficha.html.twig', [
            'producto' => $producto,
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id<\d+>}/editar', name: 'producto_editar', methods: ['GET', 'POST'])]
    #[IsGranted(ProductoVoter::EDITAR, 'producto')]
    public function editar(Producto $producto, Request $request): Response
    {
        $form = $this->createForm(ProductoType::class, $producto)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Cambios guardados.');

            return $this->redirectToRoute('producto', ['id' => $producto->getId()]);
        }

        return $this->render('producto/formulario.html.twig', ['form' => $form, 'producto' => $producto]);
    }
}
