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
 * Interface to define a step to put in the workplan, under `openApiResponseBodies`, the envelope and the JSON Schema
 * of the `data` of the answer of each route of the API, indexed by the name of the route, and under `openApiSchemas`
 * the schemas of the objects, indexed by their name in the document, and under `openApiObjectNames` the short name of
 * the class of the object of each route. A route whose answer cannot be read is not described.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 *
 * @phpstan-import-type ApiRoute from BuildOpenApiDocument
 */
interface DescribeResponsesInterface
{
    /**
     * @param ApiRoute[] $openApiRoutes
     */
    public function __invoke(
        ManagerInterface $manager,
        array $openApiRoutes,
    ): DescribeResponsesInterface;
}
