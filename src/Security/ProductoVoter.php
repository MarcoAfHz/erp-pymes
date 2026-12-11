<?php

namespace App\Security;

use App\Entity\Producto;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Producto>
 */
class ProductoVoter extends Voter
{
    public const EDITAR = 'PRODUCTO_EDITAR';
    public const MOVER_STOCK = 'PRODUCTO_MOVER_STOCK';

    public function __construct(private Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDITAR, self::MOVER_STOCK], true) && $subject instanceof Producto;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!$this->security->isGranted('ROLE_ALMACEN')) {
            $vote?->addReason('Solo el personal de almacén gestiona el catálogo y el stock.');

            return false;
        }

        // Un producto dado de baja se puede editar (por ejemplo, para reactivarlo),
        // pero no recibe movimientos de stock.
        if (self::MOVER_STOCK === $attribute && !$subject->isActivo()) {
            $vote?->addReason('El producto está dado de baja.');

            return false;
        }

        return true;
    }
}
