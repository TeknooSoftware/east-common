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
use Teknoo\East\Common\Object\DTO\PasskeyRegistration;
use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\Recipe\ChefInterface;
use Teknoo\Recipe\Promise\Promise;
use Throwable;

/**
 * Step to add a new passkey to a user, from the answer of the browser. The next steps save the user.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class RegisterPasskey
{
    public function __construct(
        private readonly PasskeyCeremonyInterface $ceremony,
    ) {
    }

    public function __invoke(
        ManagerInterface $manager,
        User $user,
        PasskeyRegistration $registration,
    ): self {
        /** @var Promise<Passkey, mixed, mixed> $promise */
        $promise = new Promise(
            null,
            static fn (#[SensitiveParameter] Throwable $error): ChefInterface => $manager->error($error),
        );

        $this->ceremony->register($user, $registration->name, $registration->credential, $promise);

        return $this;
    }
}
