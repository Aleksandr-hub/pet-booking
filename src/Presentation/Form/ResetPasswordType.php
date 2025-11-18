<?php

declare(strict_types=1);

namespace App\Presentation\Form;

use App\Application\User\Command\ResetPasswordCommand;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\FormInterface;

final class ResetPasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('token', TextType::class)
            ->add('newPassword', PasswordType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ResetPasswordCommand::class,
            'csrf_protection' => false,
            'empty_data' => static function (FormInterface $form): ResetPasswordCommand {
                return new ResetPasswordCommand(
                    (string) $form->get('token')->getData(),
                    (string) $form->get('newPassword')->getData()
                );
            },
        ]);
    }
}

