<?php

namespace App\Security;

use App\Entity\Cliente;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Permisos sobre un cliente concreto. Se usa con isGranted('CLIENTE_EDITAR', $cliente)
 * en el controlador y con is_granted() en Twig para ocultar los botones.
 *
 * @extends Voter<string, Cliente>
 */
class ClienteVoter extends Voter
{
    public const EDITAR = 'CLIENTE_EDITAR';
    public const BORRAR = 'CLIENTE_BORRAR';

    public function __construct(private Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDITAR, self::BORRAR], true) && $subject instanceof Cliente;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return match ($attribute) {
            self::EDITAR => $this->security->isGranted('ROLE_VENTAS'),
            // Borrar es irreversible: solo Administración.
            self::BORRAR => $this->security->isGranted('ROLE_ADMIN'),
            default => false,
        };
    }
}
