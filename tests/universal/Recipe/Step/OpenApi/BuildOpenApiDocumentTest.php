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

namespace Teknoo\Tests\East\Common\Recipe\Step\OpenApi;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\Common\View\ParametersBag;

use function array_keys;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(BuildOpenApiDocument::class)]
class BuildOpenApiDocumentTest extends TestCase
{
    /**
     * @param array<int, array<string, mixed>> $routes
     * @param array<string, mixed> $securitySchemes
     * @param array<string, array<string, mixed>> $requestBodies
     * @return array<string, mixed>
     */
    private function build(
        array $routes,
        string $description = '',
        array $securitySchemes = [],
        array $requestBodies = [],
    ): array {
        $bag = new ParametersBag();

        self::assertInstanceOf(
            BuildOpenApiDocument::class,
            (new BuildOpenApiDocument())(
                bag: $bag,
                openApiRoutes: $routes,
                openApiTitle: 'Title',
                openApiVersion: '1.2.3',
                openApiDescription: $description,
                openApiSecuritySchemes: $securitySchemes,
                openApiRequestBodies: $requestBodies,
            ),
        );

        $parameters = $bag->transform();
        self::assertIsArray($parameters);
        self::assertIsArray($parameters['openApiDocument']);

        return $parameters['openApiDocument'];
    }

    /**
     * @param array<string, mixed> $defaults
     * @param array<string, mixed> $openapi
     * @param string[] $methods
     * @param string[] $parameters
     * @return array<string, mixed>
     */
    private function route(
        string $name,
        string $path,
        array $methods,
        array $defaults,
        array $parameters = [],
        array $openapi = [],
    ): array {
        return [
            'name' => $name,
            'path' => $path,
            'methods' => $methods,
            'parameters' => $parameters,
            'defaults' => ['api' => 'json'] + $defaults,
            'openapi' => $openapi,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function response(string $schema, string $description = 'Success'): array
    {
        return [
            'description' => $description,
            'content' => [
                'application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/' . $schema],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function redirection(): array
    {
        return [
            'description' => 'Redirection to the resource',
            'headers' => [
                'Location' => [
                    'schema' => ['type' => 'string'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function invalidForm(): array
    {
        return [
            'description' => 'Invalid form or request',
            'content' => [
                'application/json' => [
                    'schema' => [
                        'oneOf' => [
                            ['$ref' => '#/components/schemas/FormErrorsEnvelope'],
                            ['$ref' => '#/components/schemas/ErrorEnvelope'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function body(): array
    {
        return [
            'required' => true,
            'content' => [
                'application/json' => [
                    'schema' => ['type' => 'object'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function errors(): array
    {
        return [
            '4XX' => ['$ref' => '#/components/responses/Error'],
            '5XX' => ['$ref' => '#/components/responses/Error'],
        ];
    }

    public function testWithoutRoutesAndWithoutSecurity(): void
    {
        $document = $this->build([]);

        self::assertSame('3.1.0', $document['openapi']);
        self::assertSame(['title' => 'Title', 'version' => '1.2.3'], $document['info']);
        self::assertEquals(new stdClass(), $document['paths']);
        self::assertArrayNotHasKey('security', $document);
        self::assertIsArray($document['components']);
        self::assertArrayNotHasKey('securitySchemes', $document['components']);
        self::assertSame(
            ['Meta', 'ObjectEnvelope', 'CollectionEnvelope', 'FormErrorsEnvelope', 'ErrorEnvelope'],
            array_keys($document['components']['schemas']),
        );
        self::assertSame(
            $this->response('ErrorEnvelope', 'Error'),
            $document['components']['responses']['Error'],
        );
    }

    public function testDescriptionAndSecuritySchemes(): void
    {
        $schemes = [
            'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT'],
            'apiKey' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-Key'],
        ];

        $document = $this->build([], 'The description', $schemes);

        self::assertSame(
            ['title' => 'Title', 'version' => '1.2.3', 'description' => 'The description'],
            $document['info'],
        );
        self::assertSame([['bearerAuth' => []], ['apiKey' => []]], $document['security']);
        self::assertSame($schemes, $document['components']['securitySchemes']);
    }

    public function testOperationsDeducedFromTheDefaults(): void
    {
        $document = $this->build([
            $this->route('list', '/items', ['GET'], ['itemsPerPage' => 20]),
            $this->route(
                'new',
                '/item/new',
                ['POST', 'PUT'],
                ['formClass' => 'Form', 'objectClass' => 'Item', 'route' => 'edit', 'template' => 'item'],
            ),
            $this->route('edit', '/item/{id}', ['GET', 'PATCH'], ['formClass' => 'Form'], ['id']),
            $this->route('redirect', '/item/{id}/refresh', ['POST'], ['route' => 'edit'], ['id']),
            $this->route('delete', '/item/{id}/delete', ['DELETE'], ['deleter' => '@deleter'], ['id']),
            $this->route('other_list', '/items', ['GET', 'POST'], ['template' => 'other']),
        ]);

        $id = ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']];

        self::assertSame(
            [
                '/items' => [
                    'get' => [
                        'operationId' => 'list',
                        'parameters' => [
                            [
                                'name' => 'page',
                                'in' => 'query',
                                'required' => false,
                                'schema' => ['type' => 'integer', 'minimum' => 1],
                            ],
                            [
                                'name' => 'order',
                                'in' => 'query',
                                'required' => false,
                                'schema' => ['type' => 'string'],
                            ],
                            [
                                'name' => 'direction',
                                'in' => 'query',
                                'required' => false,
                                'schema' => ['type' => 'string', 'enum' => ['ASC', 'DESC']],
                            ],
                        ],
                        'responses' => ['200' => $this->response('CollectionEnvelope')] + $this->errors(),
                    ],
                    'post' => [
                        'operationId' => 'other_list_post',
                        'responses' => ['200' => $this->response('ObjectEnvelope')] + $this->errors(),
                    ],
                ],
                '/item/new' => [
                    'post' => [
                        'operationId' => 'new_post',
                        'requestBody' => $this->body(),
                        'responses' => [
                            '302' => $this->redirection(),
                            '400' => $this->invalidForm(),
                        ] + $this->errors(),
                    ],
                    'put' => [
                        'operationId' => 'new_put',
                        'requestBody' => $this->body(),
                        'responses' => [
                            '302' => $this->redirection(),
                            '400' => $this->invalidForm(),
                        ] + $this->errors(),
                    ],
                ],
                '/item/{id}' => [
                    'get' => [
                        'operationId' => 'edit_get',
                        'parameters' => [$id],
                        'responses' => ['200' => $this->response('ObjectEnvelope')] + $this->errors(),
                    ],
                    'patch' => [
                        'operationId' => 'edit_patch',
                        'parameters' => [$id],
                        'requestBody' => $this->body(),
                        'responses' => [
                            '200' => $this->response('ObjectEnvelope'),
                            '400' => $this->invalidForm(),
                        ] + $this->errors(),
                    ],
                ],
                '/item/{id}/refresh' => [
                    'post' => [
                        'operationId' => 'redirect',
                        'parameters' => [$id],
                        'responses' => ['302' => $this->redirection()] + $this->errors(),
                    ],
                ],
                '/item/{id}/delete' => [
                    'delete' => [
                        'operationId' => 'delete',
                        'parameters' => [$id],
                        'responses' => ['200' => $this->response('ObjectEnvelope')] + $this->errors(),
                    ],
                ],
            ],
            $document['paths'],
        );
    }

    public function testTheBodyOfARouteWithAFormIsDescribed(): void
    {
        $schema = ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]];

        $document = $this->build(
            [
                $this->route('edit', '/item', ['GET', 'POST'], ['formClass' => 'Form']),
                $this->route('other', '/other', ['POST'], ['formClass' => 'Form']),
            ],
            requestBodies: ['edit' => $schema],
        );

        self::assertSame(
            ['required' => true, 'content' => ['application/json' => ['schema' => $schema]]],
            $document['paths']['/item']['post']['requestBody'],
        );
        self::assertArrayNotHasKey('requestBody', $document['paths']['/item']['get']);
        self::assertSame($this->body(), $document['paths']['/other']['post']['requestBody']);
    }

    public function testTheAnswersAreDescribedWithTheSchemasOfTheirData(): void
    {
        $schema = ['type' => 'object', 'properties' => ['name' => ['type' => 'string']], 'required' => ['name']];
        $item = ['$ref' => '#/components/schemas/Item.api'];
        $bag = new ParametersBag();

        self::assertInstanceOf(
            BuildOpenApiDocument::class,
            (new BuildOpenApiDocument())(
                bag: $bag,
                openApiRoutes: [
                    $this->route('get', '/item/{id}', ['GET'], ['loader' => '@loader'], ['id']),
                    $this->route('list', '/items', ['GET'], ['itemsPerPage' => 20]),
                    $this->route(
                        'new',
                        '/item/new',
                        ['POST'],
                        ['formClass' => 'Form', 'objectClass' => 'Item', 'route' => 'edit'],
                    ),
                    $this->route('other', '/other', ['GET'], []),
                ],
                openApiTitle: 'Title',
                openApiVersion: '1.2.3',
                openApiDescription: '',
                openApiSecuritySchemes: [],
                openApiResponseBodies: [
                    'get' => ['envelope' => 'object', 'data' => $item],
                    'list' => ['envelope' => 'collection', 'data' => $item],
                    'new' => ['envelope' => 'object', 'data' => $item],
                ],
                openApiSchemas: ['Item.api' => $schema],
            ),
        );

        $parameters = $bag->transform();
        self::assertIsArray($parameters);
        $document = $parameters['openApiDocument'];
        self::assertIsArray($document);

        self::assertSame(
            [
                '$ref' => '#/components/schemas/ObjectEnvelope',
                'properties' => [
                    'meta' => ['$ref' => '#/components/schemas/Meta'],
                    'data' => $item,
                ],
            ],
            $document['paths']['/item/{id}']['get']['responses']['200']['content']['application/json']['schema'],
        );
        self::assertSame(
            [
                '$ref' => '#/components/schemas/CollectionEnvelope',
                'properties' => [
                    'meta' => [
                        'type' => 'object',
                        'required' => ['totalPages', 'page', 'count'],
                        'properties' => [
                            'totalPages' => ['type' => 'integer'],
                            'page' => ['type' => 'integer'],
                            'count' => ['type' => 'integer'],
                        ],
                    ],
                    'data' => ['type' => 'array', 'items' => $item],
                ],
            ],
            $document['paths']['/items']['get']['responses']['200']['content']['application/json']['schema'],
        );
        self::assertSame(
            ['302' => $this->redirection(), '400' => $this->invalidForm()] + $this->errors(),
            $document['paths']['/item/new']['post']['responses'],
        );
        self::assertSame(
            ['200' => $this->response('ObjectEnvelope')] + $this->errors(),
            $document['paths']['/other']['get']['responses'],
        );
        self::assertSame(
            ['Meta', 'ObjectEnvelope', 'CollectionEnvelope', 'FormErrorsEnvelope', 'ErrorEnvelope', 'Item.api'],
            array_keys($document['components']['schemas']),
        );
        self::assertSame($schema, $document['components']['schemas']['Item.api']);
    }

    public function testTheTagAndTheSummaryComeFromTheObjectOfTheRoute(): void
    {
        $bag = new ParametersBag();

        self::assertInstanceOf(
            BuildOpenApiDocument::class,
            (new BuildOpenApiDocument())(
                bag: $bag,
                openApiRoutes: [
                    $this->route('list', '/items', ['GET'], ['itemsPerPage' => 20]),
                    $this->route('edit', '/item/{id}', ['GET', 'PUT'], ['formClass' => 'Form'], ['id']),
                    $this->route(
                        'new',
                        '/item/new',
                        ['POST'],
                        ['formClass' => 'Form', 'objectClass' => 'Item', 'route' => 'edit'],
                    ),
                    $this->route('delete', '/item/{id}/delete', ['DELETE'], ['deleter' => '@deleter'], ['id']),
                    $this->route('refresh', '/item/{id}/refresh', ['POST'], ['route' => 'edit'], ['id']),
                    $this->route('other', '/other', ['GET'], []),
                ],
                openApiTitle: 'Title',
                openApiVersion: '1.2.3',
                openApiDescription: '',
                openApiSecuritySchemes: [],
                openApiObjectNames: [
                    'list' => 'SpaceProject',
                    'edit' => 'SpaceProject',
                    'new' => 'SpaceProject',
                    'delete' => 'SpaceProject',
                    'refresh' => 'JWTConfiguration',
                ],
            ),
        );

        $parameters = $bag->transform();
        self::assertIsArray($parameters);
        $document = $parameters['openApiDocument'];
        self::assertIsArray($document);
        $paths = $document['paths'];

        self::assertSame(['Space Project'], $paths['/items']['get']['tags']);
        self::assertSame('List Space Project', $paths['/items']['get']['summary']);
        self::assertSame('Get Space Project', $paths['/item/{id}']['get']['summary']);
        self::assertSame('Edit Space Project', $paths['/item/{id}']['put']['summary']);
        self::assertSame('Create Space Project', $paths['/item/new']['post']['summary']);
        self::assertSame('Delete Space Project', $paths['/item/{id}/delete']['delete']['summary']);
        self::assertSame(['JWT Configuration'], $paths['/item/{id}/refresh']['post']['tags']);
        self::assertArrayNotHasKey('summary', $paths['/item/{id}/refresh']['post']);
        self::assertArrayNotHasKey('tags', $paths['/other']['get']);
        self::assertArrayNotHasKey('summary', $paths['/other']['get']);
    }

    public function testTheRouteOptionCompletesTheOperation(): void
    {
        $openapi = [
            'summary' => 'Edit an item',
            'tags' => ['items'],
            'security' => [],
            'formOptions' => ['foo' => 'bar'],
            'requestBody' => [
                'content' => [
                    'application/json' => [
                        'schema' => ['type' => 'object', 'required' => ['name']],
                    ],
                ],
            ],
            'responses' => [
                '200' => [
                    'description' => 'The item',
                    'content' => [
                        'application/json' => [
                            'schema' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
        ];

        $document = $this->build([
            $this->route('edit', '/item', ['GET', 'POST'], ['formClass' => 'Form'], [], $openapi),
        ]);

        $edited = [
            'description' => 'The item',
            'content' => [
                'application/json' => [
                    'schema' => ['type' => 'string'],
                ],
            ],
        ];

        self::assertSame(
            [
                'get' => [
                    'operationId' => 'edit_get',
                    'responses' => ['200' => $edited] + $this->errors(),
                    'summary' => 'Edit an item',
                    'tags' => ['items'],
                    'security' => [],
                ],
                'post' => [
                    'operationId' => 'edit_post',
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => ['type' => 'object', 'required' => ['name']],
                            ],
                        ],
                    ],
                    'responses' => [
                        '200' => $edited,
                        '400' => $this->invalidForm(),
                    ] + $this->errors(),
                    'summary' => 'Edit an item',
                    'tags' => ['items'],
                    'security' => [],
                ],
            ],
            $document['paths']['/item'],
        );
    }
}
