<?php

declare(strict_types=1);

namespace Teknoo\Tests\East\Common\Support\Fixtures\OpenApi;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class OpenApiLineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('label', TextType::class);
        $builder->add('quantity', IntegerType::class);
    }
}
