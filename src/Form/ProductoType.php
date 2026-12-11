<?php

namespace App\Form;

use App\Entity\Producto;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('sku', TextType::class, ['label' => 'Referencia (SKU)', 'attr' => ['placeholder' => 'CAF-001']])
            ->add('nombre', TextType::class, ['label' => 'Nombre'])
            ->add('descripcion', TextareaType::class, ['label' => 'Descripción', 'required' => false, 'attr' => ['rows' => 3]])
            // El usuario escribe euros y la entidad recibe céntimos (divisor 100, entero).
            ->add('precioCentimos', MoneyType::class, [
                'label' => 'Precio sin IVA',
                'currency' => 'EUR',
                'divisor' => 100,
                'input' => 'integer',
            ])
            ->add('iva', ChoiceType::class, ['label' => 'IVA', 'choices' => Producto::TIPOS_IVA])
            ->add('stockMinimo', IntegerType::class, [
                'label' => 'Stock mínimo',
                'help' => 'Por debajo de esta cantidad el producto aparece en las alertas.',
                'attr' => ['min' => 0],
            ])
            ->add('activo', CheckboxType::class, ['label' => 'A la venta', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Producto::class]);
    }
}
