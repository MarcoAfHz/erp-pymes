<?php

namespace App\Form;

use App\Entity\MovimientoStock;
use App\Form\Model\MovimientoStockDatos;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MovimientoStockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tipo', ChoiceType::class, ['label' => 'Tipo', 'choices' => MovimientoStock::TIPOS])
            ->add('cantidad', IntegerType::class, [
                'label' => 'Cantidad',
                'help' => 'En un ajuste de inventario, escribe las unidades que has contado.',
                'attr' => ['min' => 0],
            ])
            ->add('motivo', TextType::class, ['label' => 'Motivo', 'required' => false, 'attr' => ['placeholder' => 'Albarán, rotura, recuento…']]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MovimientoStockDatos::class,
            'csrf_token_id' => 'movimiento_stock',
        ]);
    }
}
