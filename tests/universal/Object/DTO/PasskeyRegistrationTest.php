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

namespace Teknoo\Tests\East\Common\Object\DTO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Teknoo\East\Common\Contracts\Object\ObjectInterface;
use Teknoo\East\Common\Object\DTO\PasskeyRegistration;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyRegistration::class)]
class PasskeyRegistrationTest extends TestCase
{
    public function testConstructor(): void
    {
        $registration = new PasskeyRegistration('My phone', '{"id":"foo"}');

        $this->assertInstanceOf(ObjectInterface::class, $registration);
        $this->assertSame('My phone', $registration->name);
        $this->assertSame('{"id":"foo"}', $registration->credential);
    }

    public function testDefaults(): void
    {
        $registration = new PasskeyRegistration();

        $this->assertSame('', $registration->name);
        $this->assertSame('', $registration->credential);
    }

    public function testSetCredential(): void
    {
        $registration = new PasskeyRegistration();

        $this->assertSame($registration, $registration->setCredential('{"id":"foo"}'));
        $this->assertSame('{"id":"foo"}', $registration->credential);
    }

    public function testSetCredentialWithNull(): void
    {
        $registration = new PasskeyRegistration('My phone', '{"id":"foo"}');

        $this->assertSame($registration, $registration->setCredential(null));
        $this->assertSame('', $registration->credential);
    }
}
