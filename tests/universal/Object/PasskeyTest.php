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

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Teknoo\East\Common\Object\Passkey;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(Passkey::class)]
class PasskeyTest extends TestCase
{
    private function buildPasskey(): Passkey
    {
        return new Passkey(
            name: 'phone',
            credentialId: 'credential',
            publicKey: 'key',
            counter: 2,
            transports: ['internal', 'hybrid'],
            aaguid: '00000000-0000-0000-0000-000000000000',
            attestationType: 'none',
            backupEligible: true,
            backupStatus: true,
            uvInitialized: true,
            createdAt: new DateTimeImmutable('2026-12-01'),
            lastUsedAt: new DateTimeImmutable('2026-12-02'),
        );
    }

    public function testConstructorAndGetters(): void
    {
        $passkey = $this->buildPasskey();

        $this->assertSame('phone', $passkey->getName());
        $this->assertSame('credential', $passkey->getCredentialId());
        $this->assertSame('key', $passkey->getPublicKey());
        $this->assertSame(2, $passkey->getCounter());
        $this->assertSame(['internal', 'hybrid'], $passkey->getTransports());
        $this->assertSame('00000000-0000-0000-0000-000000000000', $passkey->getAaguid());
        $this->assertSame('none', $passkey->getAttestationType());
        $this->assertTrue($passkey->isBackupEligible());
        $this->assertTrue($passkey->isBackedUp());
        $this->assertTrue($passkey->isUvInitialized());
        $this->assertEquals(new DateTimeImmutable('2026-12-01'), $passkey->getCreatedAt());
        $this->assertEquals(new DateTimeImmutable('2026-12-02'), $passkey->getLastUsedAt());
    }

    public function testDefaults(): void
    {
        $passkey = new Passkey();

        $this->assertSame('', $passkey->getName());
        $this->assertSame('', $passkey->getCredentialId());
        $this->assertSame('', $passkey->getPublicKey());
        $this->assertSame(0, $passkey->getCounter());
        $this->assertSame([], $passkey->getTransports());
        $this->assertSame('', $passkey->getAaguid());
        $this->assertSame('', $passkey->getAttestationType());
        $this->assertFalse($passkey->isBackupEligible());
        $this->assertFalse($passkey->isBackedUp());
        $this->assertFalse($passkey->isUvInitialized());
        $this->assertNull($passkey->getCreatedAt());
        $this->assertNull($passkey->getLastUsedAt());
    }

    public function testSetNameOnlyOnce(): void
    {
        $passkey = new Passkey();

        $this->assertSame($passkey, $passkey->setName('first'));
        $this->assertSame($passkey, $passkey->setName('second'));
        $this->assertSame('first', $passkey->getName());
    }

    public function testSetCreatedAtOnlyOnce(): void
    {
        $passkey = new Passkey();

        $this->assertSame($passkey, $passkey->setCreatedAt($first = new DateTimeImmutable('2026-12-01')));
        $this->assertSame($passkey, $passkey->setCreatedAt(new DateTimeImmutable('2026-12-02')));
        $this->assertSame($first, $passkey->getCreatedAt());
    }

    public function testValuesChangedBySignIn(): void
    {
        $passkey = $this->buildPasskey();

        $this->assertSame($passkey, $passkey->setCounter(10));
        $this->assertSame($passkey, $passkey->setBackupStatus(false));
        $this->assertSame($passkey, $passkey->setUvInitialized(false));
        $this->assertSame($passkey, $passkey->setLastUsedAt($date = new DateTimeImmutable('2026-12-03')));

        $this->assertSame(10, $passkey->getCounter());
        $this->assertFalse($passkey->isBackedUp());
        $this->assertFalse($passkey->isUvInitialized());
        $this->assertSame($date, $passkey->getLastUsedAt());
    }
}
