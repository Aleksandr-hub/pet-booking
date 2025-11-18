<?php

declare(strict_types=1);

namespace App\Presentation\Form;

use App\Application\User\Command\RequestPasswordResetCommand;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\FormInterface;

final class RequestPasswordResetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('email', EmailType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RequestPasswordResetCommand::class,
            'csrf_protection' => false,
            'empty_data' => static function (FormInterface $form): RequestPasswordResetCommand {
                return new RequestPasswordResetCommand(
                    (string) $form->get('email')->getData()
                );
            },
        ]);
    }
}

