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

namespace Teknoo\Tests\East\Common\WebAuthn;

use ArrayObject;
use DateTimeImmutable;
use DI\Container;
use DI\ContainerBuilder;
use DomainException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Teknoo\East\Common\Contracts\DBSource\Repository\UserRepositoryInterface;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Contracts\User\PasskeyOptionsStorageInterface;
use Teknoo\East\Common\Loader\UserLoader;
use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\PasskeysAuth;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\WebAuthn\PasskeyCeremony;
use Teknoo\East\Foundation\Time\DatesService;
use Teknoo\Recipe\Promise\Promise;
use Teknoo\Recipe\Promise\PromiseInterface;
use Teknoo\Tests\East\Common\WebAuthn\Support\VirtualAuthenticator;
use Throwable;

use function json_decode;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyCeremony::class)]
class PasskeyCeremonyTest extends TestCase
{
    private const string ORIGIN = 'https://example.com';

    /**
     * @var array<string, string>
     */
    private array $options = [];

    /**
     * @var array<string, User>
     */
    private array $users = [];

    private ?Throwable $databaseError = null;

    /**
     * @param array<int, mixed> $allowedOrigins
     */
    private function buildCeremony(
        string $relyingPartyId = 'example.com',
        array $allowedOrigins = [],
    ): PasskeyCeremonyInterface {
        $storage = new class ($this->options) implements PasskeyOptionsStorageInterface {
            /**
             * @param array<string, string> $options
             */
            public function __construct(
                private array &$options,
            ) {
            }

            public function store(string $challenge, string $options): PasskeyOptionsStorageInterface
            {
                $this->options[$challenge] = $options;

                return $this;
            }

            public function take(string $challenge, PromiseInterface $promise): PasskeyOptionsStorageInterface
            {
                if (!isset($this->options[$challenge])) {
                    $promise->fail(new DomainException('unknown'));

                    return $this;
                }

                $options = $this->options[$challenge];
                unset($this->options[$challenge]);
                $promise->success($options);

                return $this;
            }
        };

        $repository = $this->createStub(UserRepositoryInterface::class);
        $repository->method('findOneBy')->willReturnCallback(
            function (array $criteria, PromiseInterface $promise) use ($repository): UserRepositoryInterface {
                if (null !== $this->databaseError) {
                    $promise->fail($this->databaseError);

                    return $repository;
                }

                $credentialId = $criteria['authData.passkeys.credential_id'] ?? '';
                if (isset($this->users[$credentialId])) {
                    $promise->success($this->users[$credentialId]);

                    return $repository;
                }

                $promise->fail(new DomainException('Object not found', 404));

                return $repository;
            }
        );

        $datesService = new DatesService();
        $datesService->setCurrentDate(new DateTimeImmutable('2026-12-01 10:00:00'));

        $builder = new ContainerBuilder();
        $builder->addDefinitions(__DIR__ . '/../../../infrastructures/webauthn/di.php');
        $builder->addDefinitions([
            PasskeyOptionsStorageInterface::class => $storage,
            UserLoader::class => new UserLoader($repository),
            DatesService::class => $datesService,
            'teknoo.east.common.passkeys.rp_id' => $relyingPartyId,
            'teknoo.east.common.passkeys.rp_name' => 'Example',
            'teknoo.east.common.passkeys.allowed_origins' => new ArrayObject($allowedOrigins),
        ]);

        /** @var Container $container */
        $container = $builder->build();

        $ceremony = $container->get(PasskeyCeremonyInterface::class);
        self::assertInstanceOf(PasskeyCeremony::class, $ceremony);

        return $ceremony;
    }

    private function buildUser(string $email = 'john@example.com'): User
    {
        return new User()
            ->setEmail($email)
            ->setFirstName('John')
            ->setLastName('Doe');
    }

    private function prepareCreation(PasskeyCeremonyInterface $ceremony, User $user): string
    {
        /** @var Promise<string, string, Throwable> $promise */
        $promise = new Promise(
            static fn (string $options): string => $options,
            static fn (Throwable $error): Throwable => throw $error,
        );

        self::assertInstanceOf(PasskeyCeremonyInterface::class, $ceremony->prepareCreation($user, $promise));

        $options = $promise->fetchResult();
        self::assertIsString($options);

        return $options;
    }

    private function prepareRequest(PasskeyCeremonyInterface $ceremony): string
    {
        /** @var Promise<string, string, Throwable> $promise */
        $promise = new Promise(
            static fn (string $options): string => $options,
            static fn (Throwable $error): Throwable => throw $error,
        );

        self::assertInstanceOf(PasskeyCeremonyInterface::class, $ceremony->prepareRequest($promise));

        $options = $promise->fetchResult();
        self::assertIsString($options);

        return $options;
    }

    private function register(
        PasskeyCeremonyInterface $ceremony,
        User $user,
        string $credential,
        string $name = 'My phone',
    ): Passkey|Throwable {
        /** @var Promise<Passkey, Passkey|Throwable, Throwable> $promise */
        $promise = new Promise(
            static fn (Passkey $passkey): Passkey => $passkey,
            static fn (Throwable $error): Throwable => $error,
        );

        self::assertInstanceOf(
            PasskeyCeremonyInterface::class,
            $ceremony->register($user, $name, $credential, $promise),
        );

        $result = $promise->fetchResult();
        self::assertTrue($result instanceof Passkey || $result instanceof Throwable);

        return $result;
    }

    private function check(PasskeyCeremonyInterface $ceremony, string $credential): User|Throwable
    {
        /** @var Promise<User, User|Throwable, Throwable> $promise */
        $promise = new Promise(
            static fn (User $user): User => $user,
            static fn (Throwable $error): Throwable => $error,
        );

        self::assertInstanceOf(PasskeyCeremonyInterface::class, $ceremony->check($credential, $promise));

        $result = $promise->fetchResult();
        self::assertTrue($result instanceof User || $result instanceof Throwable);

        return $result;
    }

    private function registerPasskey(
        PasskeyCeremonyInterface $ceremony,
        User $user,
        VirtualAuthenticator $authenticator,
    ): Passkey {
        $passkey = $this->register(
            $ceremony,
            $user,
            $authenticator->create($this->prepareCreation($ceremony, $user)),
        );

        self::assertInstanceOf(Passkey::class, $passkey);
        $this->users[$passkey->getCredentialId()] = $user;

        return $passkey;
    }

    private function assertRefused(mixed $result, int $code, string $message): void
    {
        self::assertInstanceOf(DomainException::class, $result);
        self::assertSame($code, $result->getCode());
        self::assertSame($message, $result->getMessage());
    }

    public function testPrepareCreation(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();

        $options = json_decode($this->prepareCreation($ceremony, $user), true);
        self::assertIsArray($options);
        self::assertSame(['id' => 'example.com', 'name' => 'Example'], $options['rp']);
        self::assertSame('john@example.com', $options['user']['name']);
        self::assertSame('John Doe', $options['user']['displayName']);
        self::assertSame('required', $options['authenticatorSelection']['userVerification']);
        self::assertSame('required', $options['authenticatorSelection']['residentKey']);
        self::assertSame('none', $options['attestation']);
        self::assertSame(300000, $options['timeout']);
        self::assertSame([], $options['excludeCredentials'] ?? []);
        self::assertCount(1, $this->options);
    }

    public function testPrepareCreationWithExistingPasskeys(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser()->setFirstName('')->setLastName('');
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $passkey = $this->registerPasskey($ceremony, $user, $authenticator);

        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        self::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);

        $options = json_decode($this->prepareCreation($ceremony, $user), true);
        self::assertIsArray($options);
        self::assertSame($passkeysAuth->getUserHandle(), $options['user']['id']);
        self::assertSame('john@example.com', $options['user']['displayName']);
        self::assertSame($passkey->getCredentialId(), $options['excludeCredentials'][0]['id']);
    }

    public function testPrepareRequest(): void
    {
        $options = json_decode($this->prepareRequest($this->buildCeremony()), true);
        self::assertIsArray($options);
        self::assertSame('example.com', $options['rpId']);
        self::assertSame('required', $options['userVerification']);
        self::assertSame([], $options['allowCredentials'] ?? []);
        self::assertSame(300000, $options['timeout']);
    }

    public function testNotConfigured(): void
    {
        $ceremony = $this->buildCeremony('');
        $user = $this->buildUser();

        foreach (
            [
                static fn (PromiseInterface $promise) => $ceremony->prepareCreation($user, $promise),
                static fn (PromiseInterface $promise) => $ceremony->register($user, 'foo', '{}', $promise),
                static fn (PromiseInterface $promise) => $ceremony->prepareRequest($promise),
                static fn (PromiseInterface $promise) => $ceremony->check('{}', $promise),
            ] as $call
        ) {
            /** @var Promise<mixed, Throwable, Throwable> $promise */
            $promise = new Promise(
                static fn (): never => throw new RuntimeException('Must fail'),
                static fn (Throwable $error): Throwable => $error,
            );

            self::assertInstanceOf(PasskeyCeremonyInterface::class, $call($promise));
            $this->assertRefused(
                $promise->fetchResult(),
                404,
                'teknoo.east.common.passkeys.error.not_configured',
            );
        }

        self::assertSame([], $this->options);
    }

    public function testRegisterAndSignIn(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);

        $passkey = $this->registerPasskey($ceremony, $user, $authenticator);
        self::assertSame('My phone', $passkey->getName());
        self::assertSame($authenticator->getCredentialId(), $passkey->getCredentialId());
        self::assertSame(['internal'], $passkey->getTransports());
        self::assertSame('none', $passkey->getAttestationType());
        self::assertSame('00000000-0000-0000-0000-000000000000', $passkey->getAaguid());
        self::assertTrue($passkey->isBackupEligible());
        self::assertTrue($passkey->isBackedUp());
        self::assertTrue($passkey->isUvInitialized());
        self::assertSame(0, $passkey->getCounter());
        self::assertEquals(new DateTimeImmutable('2026-12-01 10:00:00'), $passkey->getCreatedAt());
        self::assertNull($passkey->getLastUsedAt());
        self::assertSame([], $this->options);

        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        self::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);
        self::assertSame($authenticator->getUserHandle(), $passkeysAuth->getUserHandle());
        self::assertSame($passkey, $passkeysAuth->getPasskey($passkey->getCredentialId()));

        $authenticator->setCounter(5);
        $result = $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony)));
        self::assertSame($user, $result);
        self::assertSame(5, $passkey->getCounter());
        self::assertEquals(new DateTimeImmutable('2026-12-01 10:00:00'), $passkey->getLastUsedAt());
        self::assertSame([], $this->options);
    }

    public function testRegisterAndSignInFromAnAllowedOrigin(): void
    {
        $ceremony = $this->buildCeremony('localhost', ['', 42, 'http://localhost:8080']);
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator('http://localhost:8080');

        $this->registerPasskey($ceremony, $user, $authenticator);
        $this->assertSame($user, $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))));

        $authenticator->setOrigin('https://localhost');
        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testRegisterASecondPasskey(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $first = $this->registerPasskey($ceremony, $user, new VirtualAuthenticator(self::ORIGIN));
        $second = $this->registerPasskey($ceremony, $user, new VirtualAuthenticator(self::ORIGIN));

        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        self::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);
        self::assertSame([$first, $second], $passkeysAuth->getPasskeys());
    }

    public function testRegisterWithInvalidCredential(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();

        $this->assertRefused(
            $this->register($ceremony, $user, 'not a json'),
            400,
            'teknoo.east.common.passkeys.error.invalid_credential',
        );
    }

    public function testRegisterWithAnAssertion(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);

        $this->assertRefused(
            $this->register($ceremony, $user, $authenticator->get($this->prepareRequest($ceremony))),
            400,
            'teknoo.east.common.passkeys.error.invalid_credential',
        );
    }

    public function testRegisterWithAnUnknownChallenge(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $credential = new VirtualAuthenticator(self::ORIGIN)->create($this->prepareCreation($ceremony, $user));
        $this->options = [];

        $this->assertRefused(
            $this->register($ceremony, $user, $credential),
            403,
            'teknoo.east.common.passkeys.error.unknown_challenge',
        );
    }

    public function testRegisterWithOptionsOfAnotherUser(): void
    {
        $ceremony = $this->buildCeremony();
        $credential = new VirtualAuthenticator(self::ORIGIN)->create(
            $this->prepareCreation($ceremony, $this->buildUser()),
        );

        $this->assertRefused(
            $this->register($ceremony, $this->buildUser('jane@example.com'), $credential),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testRegisterWithOtherUserHandle(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $credential = new VirtualAuthenticator(self::ORIGIN)->create($this->prepareCreation($ceremony, $user));
        $user->addAuthData(new PasskeysAuth('other'));

        $this->assertRefused(
            $this->register($ceremony, $user, $credential),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testRegisterWithoutUserVerification(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $credential = new VirtualAuthenticator(self::ORIGIN, userVerified: false)->create(
            $this->prepareCreation($ceremony, $user),
        );

        $this->assertRefused(
            $this->register($ceremony, $user, $credential),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
        self::assertNull($user->getOneAuthData(PasskeysAuth::class));
    }

    public function testRegisterFromAnotherOrigin(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $credential = new VirtualAuthenticator('https://evil.example.org')->create(
            $this->prepareCreation($ceremony, $user),
        );

        $this->assertRefused(
            $this->register($ceremony, $user, $credential),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testRegisterACredentialOfAnotherUser(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $credential = $authenticator->create($this->prepareCreation($ceremony, $user));
        $this->users[$authenticator->getCredentialId()] = $this->buildUser('jane@example.com');

        $this->assertRefused(
            $this->register($ceremony, $user, $credential),
            400,
            'teknoo.east.common.passkeys.error.already_exists',
        );
        self::assertNull($user->getOneAuthData(PasskeysAuth::class));
    }

    public function testRegisterTwiceTheSameCredential(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $credential = $authenticator->create($this->prepareCreation($ceremony, $user));
        $user->addAuthData(
            new PasskeysAuth(
                $authenticator->getUserHandle(),
                [new Passkey(name: 'old', credentialId: $authenticator->getCredentialId())],
            )
        );

        $this->assertRefused(
            $this->register($ceremony, $user, $credential),
            400,
            'teknoo.east.common.passkeys.error.already_exists',
        );
    }

    public function testRegisterWhenTheDatabaseFails(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $credential = new VirtualAuthenticator(self::ORIGIN)->create($this->prepareCreation($ceremony, $user));
        $this->databaseError = new RuntimeException('database');

        self::assertSame($this->databaseError, $this->register($ceremony, $user, $credential));
    }

    public function testCheckWithInvalidCredential(): void
    {
        $this->assertRefused(
            $this->check($this->buildCeremony(), '{"foo":"bar"}'),
            400,
            'teknoo.east.common.passkeys.error.invalid_credential',
        );
    }

    public function testCheckWithAnAttestation(): void
    {
        $ceremony = $this->buildCeremony();
        $credential = new VirtualAuthenticator(self::ORIGIN)->create(
            $this->prepareCreation($ceremony, $this->buildUser()),
        );

        $this->assertRefused(
            $this->check($ceremony, $credential),
            400,
            'teknoo.east.common.passkeys.error.invalid_credential',
        );
    }

    public function testCheckWithAReplayedChallenge(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);

        $credential = $authenticator->get($this->prepareRequest($ceremony));
        self::assertInstanceOf(User::class, $this->check($ceremony, $credential));

        $this->assertRefused(
            $this->check($ceremony, $credential),
            403,
            'teknoo.east.common.passkeys.error.unknown_challenge',
        );
    }

    public function testCheckWithCorruptedOptions(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $credential = $authenticator->get($this->prepareRequest($ceremony));
        foreach ($this->options as &$options) {
            $options = 'corrupted';
        }

        $this->assertRefused(
            $this->check($ceremony, $credential),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckWithAnUnknownCredential(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $authenticator->setUserHandle('foo');

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckWhenTheDatabaseFails(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $credential = $authenticator->get($this->prepareRequest($ceremony));
        $this->databaseError = new RuntimeException('database');

        self::assertSame($this->databaseError, $this->check($ceremony, $credential));
    }

    public function testCheckWithARemovedPasskey(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $passkey = $this->registerPasskey($ceremony, $user, $authenticator);

        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        self::assertInstanceOf(PasskeysAuth::class, $passkeysAuth);
        $passkeysAuth->removePasskey($passkey->getCredentialId());

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckWithAUserWithoutPasskeys(): void
    {
        $ceremony = $this->buildCeremony();
        $user = $this->buildUser();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $user, $authenticator);
        $user->removeAuthData(PasskeysAuth::class);

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckWithoutUserVerification(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $authenticator->setUserVerified(false);

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckWithAWrongSignature(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $authenticator->setWrongSignature(true);

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckFromAnotherOrigin(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $authenticator->setOrigin('https://evil.example.org');

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckForAnotherRelyingParty(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $authenticator->setRelyingPartyId('evil.example.org');

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
    }

    public function testCheckWithACounterThatDoesNotIncrease(): void
    {
        $ceremony = $this->buildCeremony();
        $authenticator = new VirtualAuthenticator(self::ORIGIN);
        $passkey = $this->registerPasskey($ceremony, $this->buildUser(), $authenticator);
        $authenticator->setCounter(3);
        self::assertInstanceOf(User::class, $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))));
        self::assertSame(3, $passkey->getCounter());

        $this->assertRefused(
            $this->check($ceremony, $authenticator->get($this->prepareRequest($ceremony))),
            403,
            'teknoo.east.common.passkeys.error.invalid',
        );
        self::assertSame(3, $passkey->getCounter());
    }
}
