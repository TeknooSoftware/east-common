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

namespace Teknoo\East\Common\Contracts\User;

use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\User;
use Teknoo\Recipe\Promise\PromiseInterface;

/**
 * Port for the registration of a passkey and for the sign in with a passkey. Each ceremony prepares the options
 * of the browser, then checks its answer. The caller saves the user.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
interface PasskeyCeremonyInterface
{
    /**
     * @param PromiseInterface<string, mixed> $promise
     */
    public function prepareCreation(User $user, PromiseInterface $promise): PasskeyCeremonyInterface;

    /**
     * @param PromiseInterface<Passkey, mixed> $promise
     */
    public function register(
        User $user,
        string $name,
        string $credential,
        PromiseInterface $promise,
    ): PasskeyCeremonyInterface;

    /**
     * @param PromiseInterface<string, mixed> $promise
     */
    public function prepareRequest(PromiseInterface $promise): PasskeyCeremonyInterface;

    /**
     * @param PromiseInterface<User, mixed> $promise
     */
    public function check(string $credential, PromiseInterface $promise): PasskeyCeremonyInterface;
}
