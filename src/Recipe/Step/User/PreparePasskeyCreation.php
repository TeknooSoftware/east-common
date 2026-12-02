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

namespace Teknoo\East\Common\Recipe\Step\User;

use SensitiveParameter;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\View\ParametersBag;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\Recipe\ChefInterface;
use Teknoo\Recipe\Promise\Promise;
use Throwable;

/**
 * Step to prepare the options to register a new passkey for a user. The view gets them as a JSON string, under the
 * key `passkeyCreationOptions`.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PreparePasskeyCreation
{
    public function __construct(
        private readonly PasskeyCeremonyInterface $ceremony,
    ) {
    }

    public function __invoke(
        ManagerInterface $manager,
        User $user,
        ParametersBag $parametersBag,
    ): self {
        /** @var Promise<string, mixed, mixed> $promise */
        $promise = new Promise(
            static function (string $options) use ($parametersBag): void {
                $parametersBag->set('passkeyCreationOptions', $options);
            },
            static fn (#[SensitiveParameter] Throwable $error): ChefInterface => $manager->error($error),
        );

        $this->ceremony->prepareCreation($user, $promise);

        return $this;
    }
}
