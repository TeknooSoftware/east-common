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
use stdClass;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Teknoo\East\CommonBundle\Recipe\Step\OpenApi\DescribeRequestBodies;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\OpenApiEmptyType;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\OpenApiFieldsType;
use Teknoo\Tests\East\Common\Support\Fixtures\OpenApi\OpenApiRequiredOptionType;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(DescribeRequestBodies::class)]
class DescribeRequestBodiesTest extends TestCase
{
    /**
     * @param array<string, mixed> $defaults
     * @param array<string, mixed> $openapi
     * @return array{name: string, path: string, methods: string[], parameters: string[], defaults: array<string, mixed>, openapi: array<string, mixed>}
     */
    private function route(string $name, array $defaults, array $openapi = []): array
    {
        return [
            'name' => $name,
            'path' => '/' . $name,
            'methods' => ['POST'],
            'parameters' => [],
            'defaults' => ['api' => 'json'] + $defaults,
            'openapi' => $openapi,
        ];
    }

    public function testInvoke(): void
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new CsrfExtension($this->createStub(CsrfTokenManagerInterface::class)))
            ->getFormFactory();

        $line = [
            'type' => 'object',
            'properties' => [
                'label' => ['type' => 'string'],
                'quantity' => ['type' => 'integer'],
            ],
        ];

        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects($this->once())
            ->method('updateWorkPlan')
            ->with(
                self::callback(
                    static function (array $workPlan) use ($line): bool {
                        self::assertEquals(
                            [
                                'openApiRequestBodies' => [
                                    'fields' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'name' => ['type' => 'string'],
                                            'email' => ['type' => 'string', 'format' => 'email'],
                                            'site' => ['type' => 'string', 'format' => 'uri'],
                                            'count' => ['type' => 'integer'],
                                            'ratio' => ['type' => 'number'],
                                            'price' => ['type' => 'number'],
                                            'rate' => ['type' => 'number'],
                                            'active' => ['type' => 'boolean'],
                                            'kind' => ['type' => 'string', 'enum' => ['kubernetes', 'compose']],
                                            'tags' => [
                                                'type' => 'array',
                                                'items' => ['type' => 'string', 'enum' => ['a', 'b']],
                                            ],
                                            'environment' => ['type' => 'string'],
                                            'user' => ['type' => 'string'],
                                            'day' => ['type' => 'string', 'format' => 'date'],
                                            'at' => ['type' => 'string', 'format' => 'date-time'],
                                            'hour' => ['type' => 'string', 'format' => 'time'],
                                            'names' => ['type' => 'array', 'items' => ['type' => 'string']],
                                            'lines' => ['type' => 'array', 'items' => $line],
                                            'others' => ['type' => 'array', 'items' => new stdClass()],
                                            'address' => $line,
                                            'token' => ['type' => 'string'],
                                            'apiOnly' => ['type' => 'string'],
                                            'withManager' => ['type' => 'string'],
                                        ],
                                    ],
                                    'with_needed_option' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'value' => ['type' => 'string'],
                                        ],
                                    ],
                                    'empty' => ['type' => 'object'],
                                ],
                            ],
                            $workPlan,
                        );

                        //The choices of a loader are never in the document
                        self::assertStringNotContainsString('secret-value', (string) json_encode($workPlan));

                        return true;
                    }
                )
            )
            ->willReturnSelf();

        self::assertInstanceOf(
            DescribeRequestBodies::class,
            (new DescribeRequestBodies($formFactory))(
                $manager,
                [
                    $this->route('fields', ['formClass' => OpenApiFieldsType::class, 'formOptions' => []]),
                    $this->route('without_form', []),
                    $this->route('missing_form', ['formClass' => 'Foo\\Missing']),
                    $this->route('missing_option', ['formClass' => OpenApiRequiredOptionType::class]),
                    $this->route(
                        'with_needed_option',
                        ['formClass' => OpenApiRequiredOptionType::class],
                        ['formOptions' => ['needed' => 'foo']],
                    ),
                    $this->route('empty', ['formClass' => OpenApiEmptyType::class]),
                ],
            ),
        );
    }
}
