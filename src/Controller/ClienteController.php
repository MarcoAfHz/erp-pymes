<?php

namespace App\Controller;

use App\Entity\Cliente;
use App\Form\ClienteType;
use App\Repository\ClienteRepository;
use App\Security\ClienteVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/clientes')]
class ClienteController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'clientes', methods: ['GET'])]
    public function listado(
        ClienteRepository $clientes,
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] int $pagina = 1,
    ): Response {
        $pagina = max(1, $pagina);
        $resultado = $clientes->buscar($q, $pagina);

        return $this->render('cliente/listado.html.twig', [
            'clientes' => $resultado,
            'q' => $q,
            'pagina' => $pagina,
            'paginas' => max(1, (int) ceil(count($resultado) / ClienteRepository::POR_PAGINA)),
        ]);
    }

    #[Route('/nuevo', name: 'cliente_nuevo', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_VENTAS')]
    public function nuevo(Request $request): Response
    {
        $cliente = new Cliente();
        $form = $this->createForm(ClienteType::class, $cliente)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($cliente);
            $this->em->flush();
            $this->addFlash('success', sprintf('Cliente %s creado.', $cliente->getNombre()));

            return $this->redirectToRoute('clientes');
        }

        return $this->render('cliente/formulario.html.twig', ['form' => $form, 'cliente' => null]);
    }

    #[Route('/{id<\d+>}/editar', name: 'cliente_editar', methods: ['GET', 'POST'])]
    #[IsGranted(ClienteVoter::EDITAR, 'cliente')]
    public function editar(Cliente $cliente, Request $request): Response
    {
        $form = $this->createForm(ClienteType::class, $cliente)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Cambios guardados.');

            return $this->redirectToRoute('clientes');
        }

        return $this->render('cliente/formulario.html.twig', ['form' => $form, 'cliente' => $cliente]);
    }

    #[Route('/{id<\d+>}/borrar', name: 'cliente_borrar', methods: ['POST'])]
    #[IsGranted(ClienteVoter::BORRAR, 'cliente')]
    public function borrar(Cliente $cliente, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('borrar-cliente'.$cliente->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'La sesión ha caducado. Vuelve a intentarlo.');

            return $this->redirectToRoute('cliente_editar', ['id' => $cliente->getId()]);
        }

        $this->em->remove($cliente);
        $this->em->flush();
        $this->addFlash('success', sprintf('Cliente %s eliminado.', $cliente->getNombre()));

        return $this->redirectToRoute('clientes');
    }
}
