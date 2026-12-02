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

namespace Teknoo\Tests\East\Common\Recipe\Step\User;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\PasskeysAuth;
use Teknoo\East\Common\Object\StoredPassword;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\Recipe\Step\User\RemovePasskey;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(RemovePasskey::class)]
class RemovePasskeyTest extends TestCase
{
    public function testInvokeWithExistingPasskeysAuth(): void
    {
        $passkeysAuth = new PasskeysAuth(
            'handle',
            [new Passkey(credentialId: 'to-remove'), new Passkey(credentialId: 'to-keep')],
        );
        $user = new User()->setAuthData([new StoredPassword(), $passkeysAuth]);

        $step = new RemovePasskey();
        $this->assertSame($step, $step(user: $user, credentialId: 'to-remove'));

        $this->assertNull($passkeysAuth->getPasskey('to-remove'));
        $this->assertInstanceOf(Passkey::class, $passkeysAuth->getPasskey('to-keep'));
    }

    public function testInvokeWithoutExistingPasskeysAuth(): void
    {
        $user = new User()->setAuthData([new StoredPassword()]);

        $step = new RemovePasskey();
        $this->assertSame($step, $step(user: $user, credentialId: 'whatever'));

        //No PasskeysAuth is added to the user
        $this->assertCount(1, [...$user->getAuthData()]);
    }
}
