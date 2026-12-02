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
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Teknoo\East\CommonBundle\Recipe\Step\OpenApi\ListApiRoutes;
use Teknoo\East\Foundation\Manager\ManagerInterface;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(ListApiRoutes::class)]
class ListApiRoutesTest extends TestCase
{
    public function testInvoke(): void
    {
        $collection = new RouteCollection();
        $collection->add(
            'api_list',
            new Route(path: '/api/items', defaults: ['api' => 'json', 'itemsPerPage' => 20], methods: ['GET']),
        );
        $collection->add(
            'api_any_method',
            new Route(path: '/api/item/{id}', defaults: ['api' => 'json'], options: ['openapi' => 'yes']),
        );
        $collection->add(
            'api_with_option',
            new Route(
                path: '/v2/item/{id}/{slug}',
                defaults: ['api' => 'json'],
                options: ['openapi' => ['summary' => 'An item']],
                methods: ['POST', 'PUT'],
            ),
        );
        $collection->add(
            'api_hidden',
            new Route(path: '/api/hidden', defaults: ['api' => 'json'], options: ['openapi' => false]),
        );
        $collection->add('web', new Route(path: '/api/web', defaults: ['template' => 'page.html.twig']));
        $collection->add('not_in_the_paths', new Route(path: '/other', defaults: ['api' => 'json']));

        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($collection);

        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects($this->once())
            ->method('updateWorkPlan')
            ->with([
                'openApiRoutes' => [
                    [
                        'name' => 'api_list',
                        'path' => '/api/items',
                        'methods' => ['GET'],
                        'parameters' => [],
                        'defaults' => ['api' => 'json', 'itemsPerPage' => 20],
                        'openapi' => [],
                    ],
                    [
                        'name' => 'api_any_method',
                        'path' => '/api/item/{id}',
                        'methods' => ['GET'],
                        'parameters' => ['id'],
                        'defaults' => ['api' => 'json'],
                        'openapi' => [],
                    ],
                    [
                        'name' => 'api_with_option',
                        'path' => '/v2/item/{id}/{slug}',
                        'methods' => ['POST', 'PUT'],
                        'parameters' => ['id', 'slug'],
                        'defaults' => ['api' => 'json'],
                        'openapi' => ['summary' => 'An item'],
                    ],
                ],
            ])
            ->willReturnSelf();

        self::assertInstanceOf(
            ListApiRoutes::class,
            (new ListApiRoutes($router))($manager, ['^/api/', '^/v2/']),
        );
    }
}
