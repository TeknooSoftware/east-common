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

namespace Teknoo\East\Common\Recipe\Step;

use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\East\Common\Query\Enum\Direction;
use Teknoo\Recipe\Ingredient\Attributes\Transform;
use Throwable;

use function is_scalar;
use function is_string;
use function strtoupper;

/**
 * Recipe step to extract from server request the required order (the column from the key `order` and the direction
 * from the key `direction`), from the request's attributes, or else from the query parameters. Like for the workplan,
 * attributes prevail : for a Live Component's request, East Foundation's router fills them with the current props of
 * the component, while the query parameters are those of the page displaying the component. The result is put in
 * the workplan at `order`
 *
 * A default column and a default order can be defined as ingredients with name `$defaultOrderColumn` and
 * `$defaultOrderDirection`
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class ExtractOrder
{
    /**
     * @return array<string, Direction>
     */
    private function extractOrder(
        ServerRequestInterface $request,
        #[Transform(transformer: [Direction::class, 'from'])] Direction $defaultOrderDirection,
        string $defaultOrderColumn
    ): array {
        $order = [];
        $queryParams = $request->getQueryParams();
        $directionValue = $request->getAttribute('direction') ?? $queryParams['direction'] ?? null;
        $orderValue = $request->getAttribute('order') ?? $queryParams['order'] ?? null;

        $direction = $defaultOrderDirection;
        if (null !== $directionValue) {
            $value = '';
            if (is_scalar($directionValue)) {
                $value = strtoupper((string) $directionValue);
            }

            $direction = match ($value) {
                'ASC', 'DESC' => Direction::from($value),
                default => throw new InvalidArgumentException(
                    message: 'teknoo.east.common.order.error.invalid_direction',
                    code: 400,
                ),
            };
        }

        if (!empty($orderValue) && is_string($orderValue)) {
            $order[$orderValue] = $direction;
        } elseif (!empty($defaultOrderColumn)) {
            $order[$defaultOrderColumn] = $direction;
        }

        return $order;
    }

    public function __invoke(
        ServerRequestInterface $request,
        ManagerInterface $manager,
        #[Transform(transformer: [Direction::class,'from'])] Direction $defaultOrderDirection = Direction::Desc,
        string $defaultOrderColumn = 'id'
    ): self {

        try {
            $listOrder = $this->extractOrder($request, $defaultOrderDirection, $defaultOrderColumn);

            $manager->updateWorkPlan([
                'order' => $listOrder,
            ]);
        } catch (Throwable $error) {
            $manager->error($error);
        }

        return $this;
    }
}
