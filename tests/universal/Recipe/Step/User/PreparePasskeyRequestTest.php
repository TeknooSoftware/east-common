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

use DomainException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Recipe\Step\User\PreparePasskeyRequest;
use Teknoo\East\Common\View\ParametersBag;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\Recipe\Promise\PromiseInterface;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PreparePasskeyRequest::class)]
class PreparePasskeyRequestTest extends TestCase
{
    public function testInvoke(): void
    {
        $ceremony = $this->createMock(PasskeyCeremonyInterface::class);
        $ceremony->expects($this->once())
            ->method('prepareRequest')
            ->willReturnCallback(
                static function (PromiseInterface $promise) use ($ceremony): PasskeyCeremonyInterface {
                    $promise->success('{"challenge":"foo"}');

                    return $ceremony;
                }
            );

        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects($this->never())->method('error');

        $bag = $this->createMock(ParametersBag::class);
        $bag->expects($this->once())->method('set')->with('passkeyOptions', '{"challenge":"foo"}');

        $this->assertInstanceOf(
            PreparePasskeyRequest::class,
            new PreparePasskeyRequest($ceremony)($manager, $bag),
        );
    }

    public function testInvokeWithAnError(): void
    {
        $error = new DomainException('teknoo.east.common.passkeys.error.not_configured', 404);

        $ceremony = $this->createMock(PasskeyCeremonyInterface::class);
        $ceremony->expects($this->once())
            ->method('prepareRequest')
            ->willReturnCallback(
                static function (PromiseInterface $promise) use ($ceremony, $error): PasskeyCeremonyInterface {
                    $promise->fail($error);

                    return $ceremony;
                }
            );

        $manager = $this->createMock(ManagerInterface::class);
        $manager->expects($this->once())->method('error')->with($error);

        $bag = $this->createMock(ParametersBag::class);
        $bag->expects($this->never())->method('set');

        $this->assertInstanceOf(
            PreparePasskeyRequest::class,
            new PreparePasskeyRequest($ceremony)($manager, $bag),
        );
    }
}
