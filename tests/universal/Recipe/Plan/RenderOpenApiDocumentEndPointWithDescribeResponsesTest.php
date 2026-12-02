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

namespace Teknoo\Tests\East\Common\Recipe\Plan;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeRequestBodiesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeResponsesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\ListApiRoutesInterface;
use Teknoo\East\Common\Recipe\Plan\RenderOpenApiDocumentEndPoint;
use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\Common\Recipe\Step\Render;
use Teknoo\East\Common\Recipe\Step\RenderError;
use Teknoo\Recipe\RecipeInterface;
use Teknoo\Tests\Recipe\Plan\BasePlanTestTrait;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(RenderOpenApiDocumentEndPoint::class)]
class RenderOpenApiDocumentEndPointWithDescribeResponsesTest extends TestCase
{
    use BasePlanTestTrait;

    private ?RecipeInterface $recipe = null;

    private ?ListApiRoutesInterface $listApiRoutes = null;

    private ?DescribeRequestBodiesInterface $describeRequestBodies = null;

    private ?DescribeResponsesInterface $describeResponses = null;

    private ?BuildOpenApiDocument $buildOpenApiDocument = null;

    private ?Render $render = null;

    private ?RenderError $renderError = null;

    /**
     * @return RecipeInterface|MockObject
     */
    public function getRecipe(): RecipeInterface
    {
        if (null === $this->recipe) {
            $this->recipe = $this->createStub(RecipeInterface::class);
        }

        return $this->recipe;
    }

    public function getListApiRoutes(): ListApiRoutesInterface
    {
        if (null === $this->listApiRoutes) {
            $this->listApiRoutes = $this->createStub(ListApiRoutesInterface::class);
        }

        return $this->listApiRoutes;
    }

    public function getDescribeRequestBodies(): DescribeRequestBodiesInterface
    {
        if (null === $this->describeRequestBodies) {
            $this->describeRequestBodies = $this->createStub(DescribeRequestBodiesInterface::class);
        }

        return $this->describeRequestBodies;
    }

    public function getDescribeResponses(): DescribeResponsesInterface
    {
        if (null === $this->describeResponses) {
            $this->describeResponses = $this->createStub(DescribeResponsesInterface::class);
        }

        return $this->describeResponses;
    }

    public function getBuildOpenApiDocument(): BuildOpenApiDocument
    {
        if (null === $this->buildOpenApiDocument) {
            $this->buildOpenApiDocument = $this->createStub(BuildOpenApiDocument::class);
        }

        return $this->buildOpenApiDocument;
    }

    /**
     * @return Render|MockObject
     */
    public function getRender(): Render
    {
        if (null === $this->render) {
            $this->render = $this->createStub(Render::class);
        }

        return $this->render;
    }

    /**
     * @return RenderError|MockObject
     */
    public function getRenderError(): RenderError
    {
        if (null === $this->renderError) {
            $this->renderError = $this->createStub(RenderError::class);
        }

        return $this->renderError;
    }

    public function buildPlan(): RenderOpenApiDocumentEndPoint
    {
        return new RenderOpenApiDocumentEndPoint(
            $this->getRecipe(),
            $this->getListApiRoutes(),
            $this->getDescribeRequestBodies(),
            $this->getBuildOpenApiDocument(),
            $this->getRender(),
            $this->getRenderError(),
            'foo.template',
            $this->getDescribeResponses(),
        );
    }
}
