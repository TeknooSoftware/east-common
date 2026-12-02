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

namespace Teknoo\Tests\East\CommonBundle\Recipe\Step\OpenApi;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;
use stdClass;
use Symfony\Component\TypeInfo\TypeContext\TypeContextFactory;
use Teknoo\East\CommonBundle\Recipe\Step\OpenApi\DescribeResponses;
use Teknoo\East\CommonBundle\Twig\Extension\ApiCollectionSerializing;
use Teknoo\East\CommonBundle\Twig\Extension\ApiObjectSerializing;
use Teknoo\East\CommonBundle\Twig\Extension\ApiObjectWithFormSerializing;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\East\Foundation\Normalizer\Object\SchemaDescriber;
use Teknoo\Tests\East\Common\Behat\Loader\MyObjectLoader;
use Teknoo\Tests\East\Common\Behat\Object\MyObject;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\OpenApiFullyQualifiedLoader;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\OpenApiObject;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\OpenApiUnknownClassLoader;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\Other\OpenApiObject as OtherOpenApiObject;
use Twig\Environment;
use Twig\Extension\AttributeExtension;
use Twig\Loader\ArrayLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(DescribeResponses::class)]
class DescribeResponsesTest extends TestCase
{
    public static function identity(mixed $value): mixed
    {
        return $value;
    }

    /**
     * @param array<string, string> $templates
     */
    private function buildTwig(array $templates): Environment
    {
        $twig = new Environment(new ArrayLoader($templates));
        $twig->addExtension(new AttributeExtension(ApiObjectSerializing::class));
        $twig->addExtension(new AttributeExtension(ApiCollectionSerializing::class));
        $twig->addExtension(new AttributeExtension(ApiObjectWithFormSerializing::class));
        $twig->addFilter(new TwigFilter('closure_filter', static fn (mixed $value): mixed => $value));
        $twig->addFilter(new TwigFilter('method_filter', [self::class, 'identity']));
        $twig->addFunction(new TwigFunction('computed', static fn (): array => []));

        return $twig;
    }

    private function buildContainer(): ContainerInterface
    {
        $services = [
            'loader.parent' => $this->createStub(MyObjectLoader::class),
            'loader.fully_qualified' => new OpenApiFullyQualifiedLoader(),
            'loader.unknown_class' => new OpenApiUnknownClassLoader(),
            'loader.without_type' => new stdClass(),
            'loader.scalar' => 'foo',
        ];

        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(
            static fn (string $id): bool => isset($services[$id]) || 'loader.failing' === $id,
        );
        $container->method('get')->willReturnCallback(
            static function (string $id) use ($services): mixed {
                if ('loader.failing' === $id) {
                    throw new RuntimeException('Missing repository');
                }

                return $services[$id];
            },
        );

        return $container;
    }

    /**
     * @param array<string, mixed> $defaults
     * @return array{name: string, path: string, methods: string[], parameters: string[], defaults: array<string, mixed>, openapi: array<string, mixed>}
     */
    private function route(string $name, array $defaults): array
    {
        return [
            'name' => $name,
            'path' => '/api/' . $name,
            'methods' => ['GET'],
            'parameters' => [],
            'defaults' => ['api' => 'json'] + $defaults,
            'openapi' => [],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function templates(): array
    {
        return [
            'no_east_filter.json.twig' => '{{ value|upper|closure_filter|method_filter }}',
            '@error_then_literal.json.twig' => <<<'TWIG'
                {{ value|east_api_object_serialization({}, 'json', {'error': true}) }}
                {{ {'id': id, 'label': 'x'}|east_api_object_serialization({}, 'json', {'error': false, 'url': url}) }}
                TWIG,
            'set_literal.json.twig' => <<<'TWIG'
                {% set object = {"task_queue_id": taskId} %}
                {{ object|east_api_object_serialization({}, 'json', {}) }}
                TWIG,
            'capture_set.json.twig' => <<<'TWIG'
                {% set object %}x{% endset %}
                {{ object|east_api_object_serialization }}
                TWIG,
            'computed_value.json.twig' => '{{ computed()|east_api_object_serialization({}) }}',
            'list_literal.json.twig' => '{{ [1, 2]|east_api_object_serialization }}',
            'empty_literal.json.twig' => '{{ {}|east_api_object_serialization }}',
            'computed_context.json.twig' => '{{ objectInstance|east_api_object_serialization(context) }}',
            'computed_groups.json.twig' => "{{ objectInstance|east_api_object_serialization({'groups': groups}) }}",
            'computed_group.json.twig' => "{{ objectInstance|east_api_object_serialization({'groups': ['api', group]}) }}",
            'api.json.twig' => <<<'TWIG'
                {{ objectInstance|east_api_object_serialization({'enable_max_depth': true, 'groups': ['api']}) }}
                TWIG,
            'default.json.twig' => '{{ objectInstance|east_api_object_serialization }}',
            'list.json.twig' => <<<'TWIG'
                {{ objectsCollection|east_api_collection_serialization(page, pageCount, {'groups': ['api']}) }}
                TWIG,
            'form.json.twig' => <<<'TWIG'
                {{ objectInstance|east_api_object_with_form_serialization(formView, context: {'groups': ['digest']}) }}
                TWIG,
        ];
    }

    /**
     * @return array<int, array{name: string, path: string, methods: string[], parameters: string[], defaults: array<string, mixed>, openapi: array<string, mixed>}>
     */
    private function routes(): array
    {
        return [
            $this->route('no_template', []),
            $this->route('unknown_template', ['template' => '@@Missing/item.json.twig']),
            $this->route('no_east_filter', ['template' => 'no_east_filter.json.twig']),
            $this->route('error_then_literal', ['template' => '@@error_then_literal.json.twig']),
            $this->route('set_literal', ['template' => 'set_literal.json.twig']),
            $this->route('capture_set', ['template' => 'capture_set.json.twig']),
            $this->route('computed_value', ['template' => 'computed_value.json.twig']),
            $this->route('list_literal', ['template' => 'list_literal.json.twig']),
            $this->route('empty_literal', ['template' => 'empty_literal.json.twig']),
            $this->route(
                'computed_context',
                ['template' => 'computed_context.json.twig', 'objectClass' => OpenApiObject::class],
            ),
            $this->route(
                'computed_groups',
                ['template' => 'computed_groups.json.twig', 'objectClass' => OpenApiObject::class],
            ),
            $this->route(
                'computed_group',
                ['template' => 'computed_group.json.twig', 'objectClass' => OpenApiObject::class],
            ),
            $this->route('object_class', ['template' => 'api.json.twig', 'objectClass' => OpenApiObject::class]),
            $this->route('same_schema', ['template' => 'api.json.twig', 'objectClass' => OpenApiObject::class]),
            $this->route('same_short_name', ['template' => 'api.json.twig', 'objectClass' => OtherOpenApiObject::class]),
            $this->route('default_groups', ['template' => 'default.json.twig', 'objectClass' => OpenApiObject::class]),
            $this->route('not_normalizable', ['template' => 'api.json.twig', 'objectClass' => stdClass::class]),
            $this->route('loader_of_parent', ['template' => 'list.json.twig', 'loader' => '@loader.parent']),
            $this->route('loader_fully_qualified', ['template' => 'form.json.twig', 'loader' => '@loader.fully_qualified']),
            $this->route('loader_escaped', ['template' => 'api.json.twig', 'loader' => '@@loader.parent']),
            $this->route('loader_not_service', ['template' => 'api.json.twig', 'loader' => 'loader.parent']),
            $this->route('loader_missing', ['template' => 'api.json.twig', 'loader' => '@loader.missing']),
            $this->route('loader_scalar', ['template' => 'api.json.twig', 'loader' => '@loader.scalar']),
            $this->route('loader_failing', ['template' => 'api.json.twig', 'loader' => '@loader.failing']),
            $this->route('loader_without_type', ['template' => 'api.json.twig', 'loader' => '@loader.without_type']),
            $this->route('loader_unknown_class', ['template' => 'api.json.twig', 'loader' => '@loader.unknown_class']),
        ];
    }

    public function testInvoke(): void
    {
        $otherName = 'Teknoo.Tests.East.Common.Support.Fixtures.OpenApi.Other.OpenApiObject.api';
        $nullableString = ['type' => ['string', 'null']];

        $expected = [
            'openApiResponseBodies' => [
                'error_then_literal' => [
                    'envelope' => 'object',
                    'data' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => new stdClass(),
                            'label' => new stdClass(),
                        ],
                        'required' => ['id', 'label'],
                    ],
                ],
                'set_literal' => [
                    'envelope' => 'object',
                    'data' => [
                        'type' => 'object',
                        'properties' => [
                            'task_queue_id' => new stdClass(),
                        ],
                        'required' => ['task_queue_id'],
                    ],
                ],
                'object_class' => [
                    'envelope' => 'object',
                    'data' => ['$ref' => '#/components/schemas/OpenApiObject.api'],
                ],
                'same_schema' => [
                    'envelope' => 'object',
                    'data' => ['$ref' => '#/components/schemas/OpenApiObject.api'],
                ],
                'same_short_name' => [
                    'envelope' => 'object',
                    'data' => ['$ref' => '#/components/schemas/' . $otherName],
                ],
                'default_groups' => [
                    'envelope' => 'object',
                    'data' => ['$ref' => '#/components/schemas/OpenApiObject.default'],
                ],
                'loader_of_parent' => [
                    'envelope' => 'collection',
                    'data' => ['$ref' => '#/components/schemas/MyObject.api'],
                ],
                'loader_fully_qualified' => [
                    'envelope' => 'object',
                    'data' => ['$ref' => '#/components/schemas/OpenApiObject.digest'],
                ],
            ],
            'openApiSchemas' => [
                'OpenApiObject.api' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                    ],
                    'required' => ['name'],
                ],
                $otherName => [
                    'type' => 'object',
                    'properties' => [
                        'enabled' => ['type' => 'boolean'],
                    ],
                    'required' => ['enabled'],
                ],
                'OpenApiObject.default' => [
                    'type' => 'object',
                    'properties' => [
                        '@class' => ['type' => 'string', 'const' => OpenApiObject::class],
                        'name' => ['type' => 'string'],
                    ],
                    'required' => ['@class', 'name'],
                ],
                'MyObject.api' => [
                    'type' => 'object',
                    'properties' => [
                        '@class' => ['type' => 'string', 'const' => MyObject::class],
                        'id' => $nullableString,
                        'name' => $nullableString,
                        'slug' => $nullableString,
                    ],
                    'required' => ['@class', 'id', 'name', 'slug'],
                ],
                'OpenApiObject.digest' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'count' => ['type' => 'integer'],
                    ],
                    'required' => ['name', 'count'],
                ],
            ],
            'openApiObjectNames' => [
                'computed_context' => 'OpenApiObject',
                'computed_groups' => 'OpenApiObject',
                'computed_group' => 'OpenApiObject',
                'object_class' => 'OpenApiObject',
                'same_schema' => 'OpenApiObject',
                'same_short_name' => 'OpenApiObject',
                'default_groups' => 'OpenApiObject',
                'not_normalizable' => 'stdClass',
                'loader_of_parent' => 'MyObject',
                'loader_fully_qualified' => 'OpenApiObject',
            ],
        ];

        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects($this->once())
            ->method('updateWorkPlan')
            ->with($expected)
            ->willReturnSelf();

        $step = new DescribeResponses(
            $this->buildTwig($this->templates()),
            $this->buildContainer(),
            new SchemaDescriber(),
            new TypeContextFactory(),
        );

        $this->assertInstanceOf(DescribeResponses::class, $step($manager, $this->routes()));
    }

    public function testInvokeWithoutTypeInfo(): void
    {
        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects($this->once())
            ->method('updateWorkPlan')
            ->with([
                'openApiResponseBodies' => [
                    'loader_fully_qualified' => [
                        'envelope' => 'object',
                        'data' => ['$ref' => '#/components/schemas/OpenApiObject.digest'],
                    ],
                ],
                'openApiSchemas' => [
                    'OpenApiObject.digest' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'count' => ['type' => 'integer'],
                        ],
                        'required' => ['name', 'count'],
                    ],
                ],
                'openApiObjectNames' => [
                    'loader_fully_qualified' => 'OpenApiObject',
                ],
            ])
            ->willReturnSelf();

        $step = new DescribeResponses(
            $this->buildTwig($this->templates()),
            $this->buildContainer(),
            new SchemaDescriber(),
        );

        $this->assertInstanceOf(
            DescribeResponses::class,
            $step(
                $manager,
                [
                    $this->route('loader_of_parent', ['template' => 'list.json.twig', 'loader' => '@loader.parent']),
                    $this->route(
                        'loader_fully_qualified',
                        ['template' => 'form.json.twig', 'loader' => '@loader.fully_qualified'],
                    ),
                ],
            ),
        );
    }
}
