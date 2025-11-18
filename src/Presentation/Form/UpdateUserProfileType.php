<?php

declare(strict_types=1);

namespace App\Presentation\Form;

use App\Application\User\Command\UpdateUserProfileCommand;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class UpdateUserProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'form.error.first_name.not_blank'),
                    new Length(max: 100, maxMessage: 'form.error.first_name.max_length'),
                ],
                'trim' => true,
            ])
            ->add('lastName', TextType::class, [
                'constraints' => [
                    new NotBlank(message: 'form.error.last_name.not_blank'),
                    new Length(max: 100, maxMessage: 'form.error.last_name.max_length'),
                ],
                'trim' => true,
            ])
            ->add('currentPassword', PasswordType::class, [
                'required' => false,
                'mapped' => false,
                'trim' => true,
            ])
            ->add('newPassword', PasswordType::class, [
                'required' => false,
                'mapped' => false,
                'trim' => true,
                'constraints' => [
                    new Length(min: 8, minMessage: 'form.error.new_password.length_min'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UpdateUserProfileCommand::class,
            'csrf_protection' => false,
            'empty_data' => static function (FormInterface $form): UpdateUserProfileCommand {
                $firstName = (string) $form->get('firstName')->getData();
                $lastName = (string) $form->get('lastName')->getData();
                $currentPassword = $form->get('currentPassword')->getData();
                $newPassword = $form->get('newPassword')->getData();

                $currentPassword = is_string($currentPassword) && $currentPassword !== '' ? $currentPassword : null;
                $newPassword = is_string($newPassword) && $newPassword !== '' ? $newPassword : null;

                return new UpdateUserProfileCommand(
                    $firstName,
                    $lastName,
                    $currentPassword,
                    $newPassword
                );
            },
        ]);
    }
}

