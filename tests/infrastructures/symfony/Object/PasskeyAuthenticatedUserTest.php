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

namespace Teknoo\Tests\East\CommonBundle\Object;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use stdClass;
use Teknoo\East\Common\Object\PasskeysAuth;
use Teknoo\East\CommonBundle\Object\AbstractUser;
use Teknoo\East\CommonBundle\Object\PasskeyAuthenticatedUser;
use Teknoo\East\Common\Object\User as BaseUser;
use TypeError;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyAuthenticatedUser::class)]
#[CoversClass(AbstractUser::class)]
class PasskeyAuthenticatedUserTest extends AbstractUserTests
{
    private ?BaseUser $user = null;

    private ?PasskeysAuth $passkeysAuth = null;

    public function getUser(bool $stub = false): (BaseUser&MockObject)|(BaseUser&Stub)
    {
        if (!$this->user instanceof BaseUser) {
            if ($stub) {
                $this->user = $this->createStub(BaseUser::class);
            } else {
                $this->user = $this->createMock(BaseUser::class);
            }

            $this->user->method('getAuthData')->willReturn([$this->getPasskeysAuth(true)]);
            $this->user->method('getOneAuthData')->willReturn($this->getStoredPassword(true));
        }

        return $this->user;
    }

    public function getPasskeysAuth(bool $stub = false): (PasskeysAuth&Stub)|(PasskeysAuth&MockObject)
    {
        if (!$this->passkeysAuth instanceof PasskeysAuth) {
            if ($stub) {
                $this->passkeysAuth = $this->createStub(PasskeysAuth::class);
            } else {
                $this->passkeysAuth = $this->createMock(PasskeysAuth::class);
            }
        }

        return $this->passkeysAuth;
    }

    public function buildObject(): PasskeyAuthenticatedUser
    {
        return new PasskeyAuthenticatedUser($this->getUser(true), $this->getPasskeysAuth(true));
    }

    public function testExceptionWithBadUser(): void
    {
        $this->expectException(TypeError::class);
        new PasskeyAuthenticatedUser(new stdClass(), $this->getPasskeysAuth(true));
    }

    public function testExceptionWithBadPasskeysAuth(): void
    {
        $this->expectException(TypeError::class);
        new PasskeyAuthenticatedUser($this->getUser(true), new stdClass());
    }

    public function testGetWrappedThirdAuth(): void
    {
        $this->assertInstanceOf(
            PasskeysAuth::class,
            $this->buildObject()->getWrappedPasskeysAuth()
        );
    }

    #[\Override]
    public function testEraseCredentials(): void
    {
        $this->buildObject()->eraseCredentials();
        $this->assertTrue(true);
    }
}
