<?php

namespace App\Form;

use App\Entity\Usuario;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UsuarioType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, ['label' => 'Nombre y apellidos'])
            ->add('email', EmailType::class, ['label' => 'Email'])
            ->add('roles', ChoiceType::class, [
                'label' => 'Rol',
                'choices' => Usuario::ROLES,
                'expanded' => true,
            ])
            // No está mapeada: el controlador la cifra antes de guardarla en la entidad.
            ->add('password', PasswordType::class, [
                'label' => 'Contraseña inicial',
                'mapped' => false,
                'help' => 'Mínimo 8 caracteres. Se guarda cifrada.',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 8, max: 72)],
                'attr' => ['autocomplete' => 'new-password'],
            ]);

        // En la entidad los roles son una lista; en el formulario se elige uno solo.
        $builder->get('roles')->addModelTransformer(new CallbackTransformer(
            fn (?array $roles): ?string => $roles[0] ?? null,
            fn (?string $rol): array => $rol ? [$rol] : [],
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Usuario::class]);
    }
}
