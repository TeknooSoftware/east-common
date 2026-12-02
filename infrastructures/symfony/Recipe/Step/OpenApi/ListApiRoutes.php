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

use Symfony\Component\Routing\RouterInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\ListApiRoutesInterface;
use Teknoo\East\Foundation\Manager\ManagerInterface;

use function is_array;
use function preg_match;

/**
 * Step to put in the workplan the routes of the JSON API, read in the routes of Symfony.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class ListApiRoutes implements ListApiRoutesInterface
{
    public function __construct(
        private readonly RouterInterface $router,
    ) {
    }

    public function __invoke(
        ManagerInterface $manager,
        array $openApiPaths,
    ): ListApiRoutesInterface {
        $routes = [];

        foreach ($this->router->getRouteCollection() as $name => $route) {
            $defaults = $route->getDefaults();
            if (empty($defaults['api'])) {
                continue;
            }

            $openApiOption = $route->getOption('openapi');
            if (false === $openApiOption) {
                continue;
            }

            $path = $route->getPath();
            $inApi = false;
            foreach ($openApiPaths as $pattern) {
                //Same delimiters as the `path` of `access_control` in Symfony
                if (1 === preg_match('{' . $pattern . '}', $path)) {
                    $inApi = true;

                    break;
                }
            }

            if (!$inApi) {
                continue;
            }

            if (!is_array($openApiOption)) {
                $openApiOption = [];
            }

            $methods = $route->getMethods();
            if (empty($methods)) {
                $methods = ['GET'];
            }

            $routes[] = [
                'name' => (string) $name,
                'path' => $path,
                'methods' => $methods,
                'parameters' => $route->compile()->getPathVariables(),
                'defaults' => $defaults,
                'openapi' => $openApiOption,
            ];
        }

        $manager->updateWorkPlan(['openApiRoutes' => $routes]);

        return $this;
    }
}
