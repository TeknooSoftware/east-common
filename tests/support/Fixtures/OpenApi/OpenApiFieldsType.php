<?php

declare(strict_types=1);

namespace Teknoo\Tests\East\Common\Support\Fixtures\OpenApi;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\ChoiceList\Loader\CallbackChoiceLoader;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\PercentType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Teknoo\East\CommonBundle\Contracts\Form\FormApiAwareInterface;
use Teknoo\East\CommonBundle\Contracts\Form\FormManagerAwareInterface;
use Teknoo\East\Foundation\Manager\ManagerInterface;

class OpenApiFieldsType extends AbstractType implements FormApiAwareInterface, FormManagerAwareInterface
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('name', TextType::class);
        $builder->add('email', EmailType::class);
        $builder->add('site', UrlType::class);
        $builder->add('count', IntegerType::class);
        $builder->add('ratio', NumberType::class);
        $builder->add('price', MoneyType::class);
        $builder->add('rate', PercentType::class);
        $builder->add('active', CheckboxType::class);
        $builder->add('kind', ChoiceType::class, ['choices' => ['Kubernetes' => 'kubernetes', 'Compose' => 'compose']]);
        $builder->add('tags', ChoiceType::class, ['choices' => ['A' => 'a', 'B' => 'b'], 'multiple' => true]);
        $builder->add('environment', ChoiceType::class, ['choices' => []]);
        $builder->add(
            'user',
            ChoiceType::class,
            [
                'choice_loader' => new CallbackChoiceLoader(
                    static fn (): array => ['Secret' => 'secret-value'],
                ),
            ],
        );
        $builder->add('day', DateType::class, ['widget' => 'single_text']);
        $builder->add('at', DateTimeType::class, ['widget' => 'single_text']);
        $builder->add('hour', TimeType::class, ['widget' => 'single_text']);
        $builder->add('names', CollectionType::class, ['entry_type' => TextType::class, 'allow_add' => true]);
        $builder->add('lines', CollectionType::class, ['entry_type' => OpenApiLineType::class, 'allow_add' => true]);
        $builder->add(
            'others',
            CollectionType::class,
            ['entry_type' => TextType::class, 'allow_add' => true, 'prototype' => false],
        );
        $builder->add('address', OpenApiLineType::class);
        $builder->add('token', HiddenType::class);
        $builder->add('locked', TextType::class, ['disabled' => true]);

        if ('json' === $options['api']) {
            $builder->add('apiOnly', TextType::class);
        }

        if ($options['manager'] instanceof ManagerInterface) {
            $builder->add('withManager', TextType::class);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'api' => null,
            'manager' => null,
        ]);
    }
}
