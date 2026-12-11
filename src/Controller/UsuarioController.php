<?php

namespace App\Controller;

use App\Entity\Usuario;
use App\Form\UsuarioType;
use App\Repository\UsuarioRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Además de este atributo, access_control en security.yaml protege todo /usuarios.
#[Route('/usuarios')]
#[IsGranted('ROLE_ADMIN')]
class UsuarioController extends AbstractController
{
    #[Route('', name: 'usuarios', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        UsuarioRepository $usuarios,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
    ): Response {
        $usuario = new Usuario();
        $form = $this->createForm(UsuarioType::class, $usuario)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $usuario->setPassword($hasher->hashPassword($usuario, $form->get('password')->getData()));
            $em->persist($usuario);
            $em->flush();
            $this->addFlash('success', sprintf('Usuario %s creado. Ya puede iniciar sesión.', $usuario->getEmail()));

            return $this->redirectToRoute('usuarios');
        }

        return $this->render('usuario/listado.html.twig', [
            'usuarios' => $usuarios->findBy([], ['nombre' => 'ASC']),
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}
