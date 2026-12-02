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

namespace Teknoo\East\Common\Recipe\Plan;

use Psr\Http\Message\ServerRequestInterface;
use Stringable;
use Teknoo\East\Common\Contracts\Recipe\Plan\RenderOpenApiDocumentEndPointInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeRequestBodiesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeResponsesInterface;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\ListApiRoutesInterface;
use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\Common\Recipe\Step\Render;
use Teknoo\East\Common\Recipe\Step\RenderError;
use Teknoo\East\Common\View\ParametersBag;
use Teknoo\Recipe\Bowl\Bowl;
use Teknoo\Recipe\Ingredient\Ingredient;
use Teknoo\Recipe\Plan\EditablePlanTrait;
use Teknoo\Recipe\RecipeInterface;
use Teknoo\Recipe\Value;

/**
 * HTTP EndPoint Recipe to render the OpenAPI document of the JSON API of the application, built from its routes.
 * The application gives all the ingredients `openApi*` in the defaults of the route, even when they are empty: the
 * query and the body of the request cannot change them. The step `DescribeResponsesInterface` is optional.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class RenderOpenApiDocumentEndPoint implements RenderOpenApiDocumentEndPointInterface
{
    use EditablePlanTrait;

    public function __construct(
        RecipeInterface $recipe,
        private readonly ListApiRoutesInterface $listApiRoutes,
        private readonly DescribeRequestBodiesInterface $describeRequestBodies,
        private readonly BuildOpenApiDocument $buildOpenApiDocument,
        private readonly Render $render,
        private readonly RenderError $renderError,
        private readonly string|Stringable|null $defaultErrorTemplate = null,
        private readonly ?DescribeResponsesInterface $describeResponses = null,
    ) {
        $this->fill($recipe);
    }

    protected function populateRecipe(RecipeInterface $recipe): RecipeInterface
    {
        $recipe = $recipe->require(new Ingredient(ServerRequestInterface::class, 'request'));
        $recipe = $recipe->require(new Ingredient('string', 'template'));
        $recipe = $recipe->require(new Ingredient('string', 'errorTemplate'));
        $recipe = $recipe->require(new Ingredient('string', 'openApiTitle'));
        $recipe = $recipe->require(new Ingredient('string', 'openApiVersion'));
        $recipe = $recipe->require(new Ingredient('string', 'openApiDescription'));
        $recipe = $recipe->require(new Ingredient('array', 'openApiPaths'));
        $recipe = $recipe->require(new Ingredient('array', 'openApiSecuritySchemes'));

        $recipe = $recipe->cook($this->listApiRoutes, ListApiRoutesInterface::class, [], 10);
        $recipe = $recipe->cook($this->describeRequestBodies, DescribeRequestBodiesInterface::class, [], 20);

        if (null !== $this->describeResponses) {
            $recipe = $recipe->cook($this->describeResponses, DescribeResponsesInterface::class, [], 30);
        }

        $recipe = $recipe->cook($this->buildOpenApiDocument, BuildOpenApiDocument::class, [], 40);
        //Only the document is rendered: the query and the body of the request cannot give a view parameter
        $recipe = $recipe->cook(
            $this->render,
            Render::class,
            [
                'objectViewKey' => new Value(null),
                'objectInstance' => new Value(null),
                'viewParameters' => ParametersBag::class,
            ],
            50,
        );

        $recipe = $recipe->onError(new Bowl($this->renderError, []));

        if (null !== $this->defaultErrorTemplate) {
            $this->addToWorkplan('errorTemplate', (string) $this->defaultErrorTemplate);
        }

        return $recipe;
    }
}
