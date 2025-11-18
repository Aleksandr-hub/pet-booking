<?php

declare(strict_types=1);

namespace App\Presentation\Form;

use App\Application\User\Command\RegisterUserCommand;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class RegisterUserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'constraints' => [
                    new NotBlank(message: 'form.error.email.not_blank'),
                    new Email(message: 'form.error.email.invalid'),
                    new Length(max: 255, maxMessage: 'form.error.email.max_length'),
                ],
            ])
            ->add('password', PasswordType::class, [
                'constraints' => [
                    new NotBlank(message: 'form.error.password.not_blank'),
                    new Length(min: 8, minMessage: 'form.error.password.length_min'),
                ],
            ])
            ->add('firstName', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'form.error.first_name.not_blank'),
                    new Length(max: 100, maxMessage: 'form.error.first_name.max_length'),
                ],
            ])
            ->add('lastName', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'form.error.last_name.not_blank'),
                    new Length(max: 100, maxMessage: 'form.error.last_name.max_length'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_protection' => false,
        ]);
    }
}

