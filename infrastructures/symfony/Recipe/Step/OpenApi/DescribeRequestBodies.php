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

namespace Teknoo\East\CommonBundle\Recipe\Step\OpenApi;

use stdClass;
use Symfony\Component\Form\ChoiceList\ChoiceListInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\PercentType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeRequestBodiesInterface;
use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\CommonBundle\Contracts\Form\FormApiAwareInterface;
use Teknoo\East\CommonBundle\Contracts\Form\FormManagerAwareInterface;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Throwable;

use function array_merge;
use function array_values;
use function class_exists;
use function in_array;
use function is_a;
use function is_array;
use function is_string;

/**
 * Step to describe with a JSON Schema the body of the routes of the API with a form, from the fields of the form built
 * as `FormHandling` builds it in the API. The body is sent without the name of the form, and a missing field keeps
 * its value: no field is required. Only static choices are listed, never the choices of a loader.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 *
 * @phpstan-import-type ApiRoute from BuildOpenApiDocument
 */
class DescribeRequestBodies implements DescribeRequestBodiesInterface
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    /**
     * @param ApiRoute[] $openApiRoutes
     */
    public function __invoke(
        ManagerInterface $manager,
        array $openApiRoutes,
    ): DescribeRequestBodiesInterface {
        $requestBodies = [];

        foreach ($openApiRoutes as $route) {
            $defaults = $route['defaults'];
            $formClass = $defaults['formClass'] ?? null;
            if (!is_string($formClass) || !class_exists($formClass)) {
                continue;
            }

            $formOptions = [];
            if (is_array($defaults['formOptions'] ?? null)) {
                $formOptions = $defaults['formOptions'];
            }

            if (is_array($route['openapi']['formOptions'] ?? null)) {
                $formOptions = array_merge($formOptions, $route['openapi']['formOptions']);
            }

            //As FormHandling in the API
            $formOptions['csrf_protection'] = false;

            if (is_a($formClass, FormApiAwareInterface::class, true)) {
                $formOptions['api'] = $defaults['api'] ?? null;
            }

            if (is_a($formClass, FormManagerAwareInterface::class, true)) {
                $formOptions['manager'] = $manager;
            }

            try {
                $form = $this->formFactory->create($formClass, null, $formOptions);
            } catch (Throwable) {
                //The form needs values known only during a request: its body stays not described
                continue;
            }

            $requestBodies[$route['name']] = $this->describe($form);
        }

        $manager->updateWorkPlan(['openApiRequestBodies' => $requestBodies]);

        return $this;
    }

    /**
     * @param FormInterface<mixed> $form
     * @return array<string, mixed>
     */
    private function describe(FormInterface $form): array
    {
        $config = $form->getConfig();

        $types = [];
        for ($type = $config->getType(); null !== $type; $type = $type->getParent()) {
            $types[] = $type->getInnerType()::class;
        }

        $schema = ['type' => 'string'];

        if ($config->getCompound()) {
            $properties = [];
            foreach ($form as $name => $child) {
                if (!$child->getConfig()->getDisabled()) {
                    $properties[$name] = $this->describe($child);
                }
            }

            $schema = ['type' => 'object'];
            if (!empty($properties)) {
                $schema['properties'] = $properties;
            }
        }

        if (in_array(ChoiceType::class, $types, true)) {
            $schema = ['type' => 'string'];

            //Only static choices are listed: a loader would read the choices from a storage, for any reader
            $choiceList = $config->getAttribute('choice_list');
            if (
                null === $config->getOption('choice_loader')
                && $choiceList instanceof ChoiceListInterface
                && !empty($choiceList->getValues())
            ) {
                $schema['enum'] = array_values($choiceList->getValues());
            }

            if (!empty($config->getOption('multiple'))) {
                $schema = ['type' => 'array', 'items' => $schema];
            }
        }

        if (in_array(CollectionType::class, $types, true)) {
            $items = new stdClass();

            $prototype = $config->getAttribute('prototype');
            if ($prototype instanceof FormInterface) {
                $items = $this->describe($prototype);
            }

            $schema = ['type' => 'array', 'items' => $items];
        }

        if (in_array(CheckboxType::class, $types, true)) {
            $schema = ['type' => 'boolean'];
        }

        if (in_array(IntegerType::class, $types, true)) {
            $schema = ['type' => 'integer'];
        }

        if (
            in_array(NumberType::class, $types, true)
            || in_array(MoneyType::class, $types, true)
            || in_array(PercentType::class, $types, true)
        ) {
            $schema = ['type' => 'number'];
        }

        if (in_array(EmailType::class, $types, true)) {
            $schema = ['type' => 'string', 'format' => 'email'];
        }

        if (in_array(UrlType::class, $types, true)) {
            $schema = ['type' => 'string', 'format' => 'uri'];
        }

        if ('single_text' === $config->getOption('widget')) {
            if (in_array(DateType::class, $types, true)) {
                $schema = ['type' => 'string', 'format' => 'date'];
            }

            if (in_array(DateTimeType::class, $types, true)) {
                $schema = ['type' => 'string', 'format' => 'date-time'];
            }

            if (in_array(TimeType::class, $types, true)) {
                $schema = ['type' => 'string', 'format' => 'time'];
            }
        }

        return $schema;
    }
}
