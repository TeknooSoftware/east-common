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

namespace Teknoo\Tests\East\Common\Object;

use DomainException;
use MultipleIterator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\PasskeysAuth;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeysAuth::class)]
class PasskeysAuthTest extends TestCase
{
    private function createPasskey(string $credentialId): Passkey
    {
        return new Passkey(name: 'key ' . $credentialId, credentialId: $credentialId);
    }

    public function testGetUserHandle(): void
    {
        $this->assertSame('handle', new PasskeysAuth('handle')->getUserHandle());
        $this->assertSame('', new PasskeysAuth()->getUserHandle());
    }

    public function testGetPasskeys(): void
    {
        $passkeysAuth = new PasskeysAuth('h', [$this->createPasskey('a'), $this->createPasskey('b')]);

        $this->assertCount(2, [...$passkeysAuth->getPasskeys()]);
        $this->assertSame([], new PasskeysAuth()->getPasskeys());
    }

    public function testGetPasskeyFound(): void
    {
        $passkeysAuth = new PasskeysAuth('h', [$this->createPasskey('x'), $y = $this->createPasskey('y')]);

        $this->assertSame($y, $passkeysAuth->getPasskey('y'));
    }

    public function testGetPasskeyNotFound(): void
    {
        $passkeysAuth = new PasskeysAuth('h', [$this->createPasskey('x'), $this->createPasskey('y')]);

        $this->assertNull($passkeysAuth->getPasskey('z'));
    }

    public function testAddPasskeyDuplicateThrows(): void
    {
        $passkeysAuth = new PasskeysAuth('h', [$this->createPasskey('dup')]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('teknoo.east.common.passkeys.error.already_exists');
        $this->expectExceptionCode(400);

        $passkeysAuth->addPasskey($this->createPasskey('dup'));
    }

    public function testAddPasskeyNotAvailable(): void
    {
        $passkeysAuth = new PasskeysAuth('h', new MultipleIterator());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('teknoo.east.common.passkeys.error.list_not_accessible');
        $this->expectExceptionCode(500);

        $passkeysAuth->addPasskey($this->createPasskey('dup'));
    }

    public function testAddPasskeyNoDuplicateReturnsSelf(): void
    {
        $passkeysAuth = new PasskeysAuth('h', [$this->createPasskey('a')]);

        $this->assertSame($passkeysAuth, $passkeysAuth->addPasskey($added = $this->createPasskey('b')));
        $this->assertSame($added, $passkeysAuth->getPasskey('b'));
    }

    public function testRemovePasskey(): void
    {
        $passkeysAuth = new PasskeysAuth('h', [$this->createPasskey('a'), $this->createPasskey('b')]);

        $this->assertSame($passkeysAuth, $passkeysAuth->removePasskey('a'));
        $remaining = [...$passkeysAuth->getPasskeys()];

        $this->assertCount(1, $remaining);
        $this->assertSame('b', $remaining[0]->getCredentialId());
    }
}
