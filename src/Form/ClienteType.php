<?php

namespace App\Form;

use App\Entity\Cliente;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ClienteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, ['label' => 'Nombre o razón social', 'attr' => ['placeholder' => 'Distribuciones Norte S.L.']])
            ->add('nif', TextType::class, ['label' => 'NIF / CIF', 'attr' => ['placeholder' => 'B12345678']])
            ->add('email', EmailType::class, ['label' => 'Email', 'required' => false])
            ->add('telefono', TelType::class, ['label' => 'Teléfono', 'required' => false])
            ->add('direccion', TextType::class, ['label' => 'Dirección', 'required' => false])
            ->add('ciudad', TextType::class, ['label' => 'Ciudad', 'required' => false])
            ->add('activo', CheckboxType::class, ['label' => 'Cliente activo', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Cliente::class]);
    }
}
