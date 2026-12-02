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

namespace Teknoo\East\Common\Contracts\Recipe\Step\OpenApi;

use Teknoo\East\Foundation\Manager\ManagerInterface;

/**
 * Interface to define a step to put in the workplan, under `openApiRoutes`, the routes of the JSON API of the
 * application. A route is in the API when its default `api` is not empty and when its path matches one of the
 * patterns `openApiPaths`. The route option `openapi` at `false` removes a route.
 *
 * Each route is an array with its `name`, its `path`, its `methods` (`GET` when the route accepts all methods), its
 * path `parameters`, its `defaults` and its option `openapi`.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
interface ListApiRoutesInterface
{
    /**
     * @param string[] $openApiPaths regular expressions, without delimiters, as `path` in `access_control`
     */
    public function __invoke(
        ManagerInterface $manager,
        array $openApiPaths,
    ): ListApiRoutesInterface;
}
