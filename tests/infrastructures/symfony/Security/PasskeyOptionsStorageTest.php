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

namespace Teknoo\Tests\East\CommonBundle\Security;

use DateTimeImmutable;
use DomainException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Teknoo\East\Common\Contracts\User\PasskeyOptionsStorageInterface;
use Teknoo\East\CommonBundle\Security\PasskeyOptionsStorage;
use Teknoo\East\Foundation\Time\DatesService;
use Teknoo\Recipe\Promise\Promise;
use Throwable;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyOptionsStorage::class)]
class PasskeyOptionsStorageTest extends TestCase
{
    private ?Session $session = null;

    private ?DatesService $datesService = null;

    private function getSession(): Session
    {
        if (null === $this->session) {
            $this->session = new Session(new MockArraySessionStorage());
        }

        return $this->session;
    }

    private function getDatesService(): DatesService
    {
        if (null === $this->datesService) {
            $this->datesService = new DatesService();
            $this->datesService->setCurrentDate(new DateTimeImmutable('2026-12-01 10:00:00'));
        }

        return $this->datesService;
    }

    private function buildStorage(bool $withSession = true): PasskeyOptionsStorage
    {
        $requestStack = new RequestStack();
        if ($withSession) {
            $request = new Request();
            $request->setSession($this->getSession());
            $requestStack->push($request);
        }

        return new PasskeyOptionsStorage($requestStack, $this->getDatesService(), 300);
    }

    private function take(PasskeyOptionsStorage $storage, string $challenge): string|Throwable
    {
        /** @var Promise<string, string|Throwable, mixed> $promise */
        $promise = new Promise(
            static fn (string $options): string => $options,
            static fn (Throwable $error): Throwable => $error,
        );

        $this->assertInstanceOf(PasskeyOptionsStorageInterface::class, $storage->take($challenge, $promise));

        $result = $promise->fetchResult();
        $this->assertTrue(is_string($result) || $result instanceof Throwable);

        return $result;
    }

    private function assertUnknown(mixed $result): void
    {
        $this->assertInstanceOf(DomainException::class, $result);
        $this->assertSame('teknoo.east.common.passkeys.error.unknown_challenge', $result->getMessage());
        $this->assertSame(403, $result->getCode());
    }

    public function testStoreAndTakeOnce(): void
    {
        $storage = $this->buildStorage();

        $this->assertInstanceOf(PasskeyOptionsStorageInterface::class, $storage->store('foo', '{"foo":1}'));
        $this->assertInstanceOf(PasskeyOptionsStorageInterface::class, $storage->store('bar', '{"bar":1}'));

        $this->assertSame('{"foo":1}', $this->take($storage, 'foo'));
        $this->assertUnknown($this->take($storage, 'foo'));
        $this->assertSame('{"bar":1}', $this->take($storage, 'bar'));
    }

    public function testTakeUnknownChallenge(): void
    {
        $this->assertUnknown($this->take($this->buildStorage(), 'foo'));
    }

    public function testTakeWithAWrongValueInSession(): void
    {
        $this->getSession()->set('teknoo_east_common_passkeys_options', 'foo');
        $this->assertUnknown($this->take($this->buildStorage(), 'foo'));

        $this->getSession()->set('teknoo_east_common_passkeys_options', ['foo' => ['options' => 1]]);
        $this->assertUnknown($this->take($this->buildStorage(), 'foo'));
    }

    public function testTakeExpiredOptions(): void
    {
        $storage = $this->buildStorage();
        $storage->store('foo', '{"foo":1}');

        $this->getDatesService()->setCurrentDate(new DateTimeImmutable('2026-12-01 10:05:00'));

        $this->assertUnknown($this->take($storage, 'foo'));
    }

    public function testStoreRemovesExpiredAndOldOptions(): void
    {
        $storage = $this->buildStorage();
        $this->getSession()->set(
            'teknoo_east_common_passkeys_options',
            [
                'expired' => ['options' => '{}', 'expires_at' => 1],
                'wrong' => 'foo',
                'without_date' => ['options' => '{}'],
            ],
        );

        for ($i = 0; $i < 12; ++$i) {
            $storage->store('challenge' . $i, '{"i":' . $i . '}');
        }

        $stored = $this->getSession()->get('teknoo_east_common_passkeys_options');
        $this->assertIsArray($stored);
        $this->assertCount(10, $stored);
        $this->assertArrayNotHasKey('expired', $stored);
        $this->assertArrayNotHasKey('challenge0', $stored);
        $this->assertArrayNotHasKey('challenge1', $stored);
        $this->assertSame('{"i":11}', $this->take($storage, 'challenge11'));
    }

    public function testStoreWithAWrongValueInSession(): void
    {
        $storage = $this->buildStorage();
        $this->getSession()->set('teknoo_east_common_passkeys_options', 'foo');

        $storage->store('foo', '{"foo":1}');

        $this->assertSame('{"foo":1}', $this->take($storage, 'foo'));
    }

    public function testTakeWithoutSession(): void
    {
        $this->assertInstanceOf(SessionNotFoundException::class, $this->take($this->buildStorage(false), 'foo'));
    }
}
