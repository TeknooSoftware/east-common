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

use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\Foundation\Manager\ManagerInterface;

/**
 * Interface to define a step to put in the workplan, under `openApiRequestBodies`, the JSON Schema of the body of each
 * route of the API with a form (`formClass`), indexed by the name of the route. The form is built as in the API, with
 * the `formOptions` of the route, completed by the `formOptions` of the route option `openapi`. A form that cannot be
 * built without the values of a request is not described.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 *
 * @phpstan-import-type ApiRoute from BuildOpenApiDocument
 */
interface DescribeRequestBodiesInterface
{
    /**
     * @param ApiRoute[] $openApiRoutes
     */
    public function __invoke(
        ManagerInterface $manager,
        array $openApiRoutes,
    ): DescribeRequestBodiesInterface;
}
