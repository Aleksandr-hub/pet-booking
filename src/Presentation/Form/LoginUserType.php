<?php

declare(strict_types=1);

namespace App\Presentation\Form;

use App\Application\User\Command\LoginUserCommand;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;

final class LoginUserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'mapped' => false,
                'constraints' => [
                    new NotBlank(message: 'form.error.email.not_blank'),
                    new Email(message: 'form.error.email.invalid'),
                ],
            ])
            ->add('password', PasswordType::class, [
                'mapped' => false,
                'constraints' => [
                    new NotBlank(message: 'form.error.password.not_blank'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LoginUserCommand::class,
            'csrf_protection' => false,
            'empty_data' => static function (FormInterface $form): LoginUserCommand {
                return new LoginUserCommand(
                    (string) $form->get('email')->getData(),
                    (string) $form->get('password')->getData()
                );
            },
        ]);
    }
}

