<?php

/*
 * East Common.
 *
 * LICENSE
 *
 * This source file is subject to the 3-Clause BSD license
 * it is available in LICENSE file at the root of this package
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to richard@teknoo.software so we can send you a copy immediately.
 *
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 *
 * @link        https://teknoo.software/east-collection/common Project website
 *
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */

declare(strict_types=1);

namespace Teknoo\East\CommonBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Teknoo\East\Common\Object\DTO\PasskeyRegistration;

/**
 * Symfony form to register a new passkey: its name and the answer of the browser, in a hidden field.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PasskeyType extends AbstractType
{
    /**
     * @param FormBuilderInterface<PasskeyRegistration|null> $builder
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            'name',
            TextType::class,
            [
                'required' => true,
                'empty_data' => '',
                'label' => 'teknoo.east.common.passkeys.form.name',
                'constraints' => [
                    new NotBlank(),
                    new Length(max: 100),
                ],
            ],
        );

        $builder->add(
            'credential',
            HiddenType::class,
            [
                'required' => true,
                'constraints' => [
                    new NotBlank(message: 'teknoo.east.common.passkeys.error.missing'),
                ],
            ],
        );

        //Without a transformer, a hidden field turns an empty value into null: the model keeps a string
        $builder->get('credential')->addViewTransformer(
            new CallbackTransformer(
                static fn (mixed $value): mixed => $value,
                static fn (mixed $value): mixed => $value,
            )
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setDefaults([
            'data_class' => PasskeyRegistration::class,
        ]);
    }
}
