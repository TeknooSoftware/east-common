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

namespace Teknoo\East\Common\Recipe\Step\OpenApi;

use stdClass;
use Teknoo\East\Common\View\ParametersBag;

use function array_is_list;
use function array_keys;
use function count;
use function in_array;
use function is_array;
use function strtolower;

/**
 * Step to build the OpenAPI 3.1 document of the routes of the JSON API, listed in the workplan under `openApiRoutes`.
 * It deduces each operation from the defaults of its route, as the endpoints of East Common use them, and from the
 * envelopes `{meta, data}` of the Twig extensions of East Common. The schemas of the bodies, in `openApiRequestBodies`,
 * describe the bodies of the routes with a form. The route option `openapi` completes or replaces the deduced
 * operation. The step puts the document in the view parameters under `openApiDocument`.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 *
 * @phpstan-type ApiRoute array{
 *     name: string,
 *     path: string,
 *     methods: string[],
 *     parameters: string[],
 *     defaults: array<string, mixed>,
 *     openapi: array<string, mixed>,
 * }
 */
class BuildOpenApiDocument
{
    private const string SCHEMAS = '#/components/schemas/';

    /**
     * @param ApiRoute[] $openApiRoutes
     * @param array<string, mixed> $openApiSecuritySchemes
     * @param array<string, array<string, mixed>> $openApiRequestBodies
     */
    public function __invoke(
        ParametersBag $bag,
        array $openApiRoutes,
        string $openApiTitle,
        string $openApiVersion,
        string $openApiDescription,
        array $openApiSecuritySchemes,
        array $openApiRequestBodies = [],
    ): self {
        $info = [
            'title' => $openApiTitle,
            'version' => $openApiVersion,
        ];

        if ('' !== $openApiDescription) {
            $info['description'] = $openApiDescription;
        }

        $paths = [];
        foreach ($openApiRoutes as $route) {
            foreach ($route['methods'] as $method) {
                $httpMethod = strtolower($method);

                //Like the router, the first route of a path and a method wins
                if (isset($paths[$route['path']][$httpMethod])) {
                    continue;
                }

                $paths[$route['path']][$httpMethod] = $this->buildOperation($route, $method, $openApiRequestBodies);
            }
        }

        $document = [
            'openapi' => '3.1.0',
            'info' => $info,
            'paths' => $paths,
        ];

        if (empty($paths)) {
            $document['paths'] = new stdClass();
        }

        $integer = ['type' => 'integer'];
        $string = ['type' => 'string'];
        $errorSchema = ['$ref' => self::SCHEMAS . 'ErrorEnvelope'];

        $document['components'] = [
            'schemas' => [
                'Meta' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => $string,
                        '@class' => $string,
                    ],
                ],
                'ObjectEnvelope' => [
                    'type' => 'object',
                    'required' => ['meta', 'data'],
                    'properties' => [
                        'meta' => ['$ref' => self::SCHEMAS . 'Meta'],
                        'data' => new stdClass(),
                    ],
                ],
                'CollectionEnvelope' => [
                    'type' => 'object',
                    'required' => ['meta', 'data'],
                    'properties' => [
                        'meta' => [
                            'type' => 'object',
                            'required' => ['totalPages', 'page', 'count'],
                            'properties' => [
                                'totalPages' => $integer,
                                'page' => $integer,
                                'count' => $integer,
                            ],
                        ],
                        'data' => [
                            'type' => 'array',
                            'items' => new stdClass(),
                        ],
                    ],
                ],
                'FormErrorsEnvelope' => [
                    'type' => 'object',
                    'required' => ['meta', 'data'],
                    'properties' => [
                        'meta' => [
                            'type' => 'object',
                            'required' => ['errors'],
                            'properties' => [
                                'errors' => ['const' => true],
                            ],
                        ],
                        'data' => [
                            'type' => 'object',
                            'description' => 'Messages of the invalid fields, by path of field (`.name`)',
                            'additionalProperties' => $string,
                        ],
                    ],
                ],
                'ErrorEnvelope' => [
                    'type' => 'object',
                    'required' => ['meta', 'data'],
                    'properties' => [
                        'meta' => [
                            'type' => 'object',
                            'required' => ['error'],
                            'properties' => [
                                'error' => ['const' => true],
                            ],
                        ],
                        'data' => [
                            'type' => 'object',
                            'required' => ['code', 'message'],
                            'properties' => [
                                'code' => $integer,
                                'message' => $string,
                                'previous' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'object',
                                        'required' => ['code', 'message'],
                                        'properties' => [
                                            'code' => $integer,
                                            'message' => $string,
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'responses' => [
                'Error' => [
                    'description' => 'Error',
                    'content' => [
                        'application/json' => [
                            'schema' => $errorSchema,
                        ],
                    ],
                ],
            ],
        ];

        if (!empty($openApiSecuritySchemes)) {
            $document['components']['securitySchemes'] = $openApiSecuritySchemes;

            $security = [];
            foreach (array_keys($openApiSecuritySchemes) as $schemeName) {
                $security[] = [$schemeName => []];
            }

            $document['security'] = $security;
        }

        $bag->set('openApiDocument', $document);

        return $this;
    }

    /**
     * @param ApiRoute $route
     * @param array<string, array<string, mixed>> $requestBodies
     * @return array<mixed>
     */
    private function buildOperation(array $route, string $method, array $requestBodies): array
    {
        $defaults = $route['defaults'];
        $hasBody = in_array($method, ['POST', 'PUT', 'PATCH'], true);
        $hasForm = !empty($defaults['formClass']);
        $isList = isset($defaults['itemsPerPage']);

        $operation = [
            'operationId' => $route['name'],
        ];

        if (1 < count($route['methods'])) {
            $operation['operationId'] = $route['name'] . '_' . strtolower($method);
        }

        $parameters = [];
        foreach ($route['parameters'] as $parameter) {
            $parameters[] = [
                'name' => $parameter,
                'in' => 'path',
                'required' => true,
                'schema' => ['type' => 'string'],
            ];
        }

        if ($isList) {
            $parameters[] = [
                'name' => 'page',
                'in' => 'query',
                'required' => false,
                'schema' => ['type' => 'integer', 'minimum' => 1],
            ];
            $parameters[] = [
                'name' => 'order',
                'in' => 'query',
                'required' => false,
                'schema' => ['type' => 'string'],
            ];
            $parameters[] = [
                'name' => 'direction',
                'in' => 'query',
                'required' => false,
                'schema' => ['type' => 'string', 'enum' => ['ASC', 'DESC']],
            ];
        }

        if (!empty($parameters)) {
            $operation['parameters'] = $parameters;
        }

        if ($hasForm && $hasBody) {
            $operation['requestBody'] = [
                'required' => true,
                'content' => [
                    'application/json' => [
                        'schema' => $requestBodies[$route['name']] ?? ['type' => 'object'],
                    ],
                ],
            ];
        }

        $redirection = [
            'description' => 'Redirection to the resource',
            'headers' => [
                'Location' => [
                    'schema' => ['type' => 'string'],
                ],
            ],
        ];

        $isCreation = $hasForm && $hasBody && !empty($defaults['objectClass']) && !empty($defaults['route']);
        $redirectsOnly = !empty($defaults['route']) && empty($defaults['template']);

        $responses = match (true) {
            $redirectsOnly, $isCreation => [
                '302' => $redirection,
            ],
            $isList => [
                '200' => [
                    'description' => 'Success',
                    'content' => [
                        'application/json' => [
                            'schema' => ['$ref' => self::SCHEMAS . 'CollectionEnvelope'],
                        ],
                    ],
                ],
            ],
            default => [
                '200' => [
                    'description' => 'Success',
                    'content' => [
                        'application/json' => [
                            'schema' => ['$ref' => self::SCHEMAS . 'ObjectEnvelope'],
                        ],
                    ],
                ],
            ],
        };

        if ($hasForm && $hasBody) {
            $responses['400'] = [
                'description' => 'Invalid form or request',
                'content' => [
                    'application/json' => [
                        'schema' => [
                            'oneOf' => [
                                ['$ref' => self::SCHEMAS . 'FormErrorsEnvelope'],
                                ['$ref' => self::SCHEMAS . 'ErrorEnvelope'],
                            ],
                        ],
                    ],
                ],
            ];
        }

        $responses['4XX'] = ['$ref' => '#/components/responses/Error'];
        $responses['5XX'] = ['$ref' => '#/components/responses/Error'];

        $operation['responses'] = $responses;

        $openApi = $route['openapi'];
        unset($openApi['formOptions']);
        if (!$hasBody) {
            unset($openApi['requestBody']);
        }

        return $this->merge($operation, $openApi);
    }

    /**
     * A schema of the option replaces the deduced schema. Lists replace lists. Other maps are merged.
     *
     * @param array<mixed> $operation
     * @param array<mixed> $openApi
     * @return array<mixed>
     */
    private function merge(array $operation, array $openApi): array
    {
        foreach ($openApi as $key => $value) {
            if (
                'schema' !== $key
                && is_array($value)
                && !array_is_list($value)
                && isset($operation[$key])
                && is_array($operation[$key])
            ) {
                $operation[$key] = $this->merge($operation[$key], $value);

                continue;
            }

            $operation[$key] = $value;
        }

        return $operation;
    }
}
