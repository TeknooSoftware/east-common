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

namespace Teknoo\Tests\East\CommonBundle\Security\Authenticator;

use DomainException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\AuthenticationServiceException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\HttpUtils;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Object\User;
use Teknoo\East\CommonBundle\Security\Authentication\Token\PasskeyToken;
use Teknoo\East\CommonBundle\Security\Authenticator\PasskeyAuthenticator;
use Teknoo\East\CommonBundle\Writer\SymfonyUserWriter;
use Teknoo\Recipe\Promise\PromiseInterface;
use Throwable;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyAuthenticator::class)]
class PasskeyAuthenticatorTest extends TestCase
{
    private function buildCeremony(User|Throwable|null $result): PasskeyCeremonyInterface
    {
        $ceremony = $this->createMock(PasskeyCeremonyInterface::class);
        if (null === $result) {
            $ceremony->expects($this->never())->method('check');

            return $ceremony;
        }

        $ceremony->expects($this->once())
            ->method('check')
            ->with('{"id":"foo"}')
            ->willReturnCallback(
                static function (string $credential, PromiseInterface $promise) use ($ceremony, $result) {
                    if ($result instanceof Throwable) {
                        $promise->fail($result);
                    } else {
                        $promise->success($result);
                    }

                    return $ceremony;
                }
            );

        return $ceremony;
    }

    private function buildAuthenticator(
        ?PasskeyCeremonyInterface $ceremony = null,
        ?UserProviderInterface $provider = null,
        ?SymfonyUserWriter $writer = null,
        bool $enableCsrf = false,
        ?AuthenticationSuccessHandlerInterface $successHandler = null,
        ?AuthenticationFailureHandlerInterface $failureHandler = null,
    ): PasskeyAuthenticator {
        $ceremony ??= $this->createStub(PasskeyCeremonyInterface::class);

        return new PasskeyAuthenticator(
            ceremony: static fn (): PasskeyCeremonyInterface => $ceremony,
            userProvider: $provider ?? $this->createStub(UserProviderInterface::class),
            successHandler: $successHandler ?? $this->createStub(AuthenticationSuccessHandlerInterface::class),
            failureHandler: $failureHandler ?? $this->createStub(AuthenticationFailureHandlerInterface::class),
            httpUtils: new HttpUtils(),
            userWriter: $writer ?? $this->createStub(SymfonyUserWriter::class),
            checkPath: '/passkey/check',
            enableCsrf: $enableCsrf,
        );
    }

    private function buildRequest(array $parameters = ['_passkey_credential' => '{"id":"foo"}']): Request
    {
        return Request::create('https://foo.com/passkey/check', 'POST', $parameters);
    }

    public function testSupports(): void
    {
        //The ceremony is not built to know if a request is supported
        $authenticator = new PasskeyAuthenticator(
            ceremony: static fn (): never => throw new RuntimeException('The ceremony must not be built'),
            userProvider: $this->createStub(UserProviderInterface::class),
            successHandler: $this->createStub(AuthenticationSuccessHandlerInterface::class),
            failureHandler: $this->createStub(AuthenticationFailureHandlerInterface::class),
            httpUtils: new HttpUtils(),
            userWriter: $this->createStub(SymfonyUserWriter::class),
            checkPath: '/passkey/check',
        );

        $this->assertTrue($authenticator->supports($this->buildRequest()));
        $this->assertFalse($authenticator->supports(Request::create('https://foo.com/passkey/check')));
        $this->assertFalse($authenticator->supports(Request::create('https://foo.com/other', 'POST')));
    }

    public function testAuthenticateWithoutCredential(): void
    {
        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessage('teknoo.east.common.passkeys.error.missing');

        $this->buildAuthenticator($this->buildCeremony(null))->authenticate($this->buildRequest([]));
    }

    public function testAuthenticateRefusedByTheCeremony(): void
    {
        $writer = $this->createMock(SymfonyUserWriter::class);
        $writer->expects($this->never())->method('save');

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessage('teknoo.east.common.passkeys.error.invalid');

        $this->buildAuthenticator(
            ceremony: $this->buildCeremony(new DomainException('teknoo.east.common.passkeys.error.invalid', 403)),
            writer: $writer,
        )->authenticate($this->buildRequest());
    }

    public function testAuthenticateWhenTheDatabaseFails(): void
    {
        $this->expectException(AuthenticationServiceException::class);
        $this->expectExceptionMessage('teknoo.east.common.passkeys.error.unavailable');

        $this->buildAuthenticator(
            ceremony: $this->buildCeremony(new RuntimeException('database')),
        )->authenticate($this->buildRequest());
    }

    public function testAuthenticateWhenTheCeremonyDoesNotAnswer(): void
    {
        $ceremony = $this->createMock(PasskeyCeremonyInterface::class);
        $ceremony->expects($this->once())->method('check')->willReturnSelf();

        $writer = $this->createMock(SymfonyUserWriter::class);
        $writer->expects($this->never())->method('save');

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessage('teknoo.east.common.passkeys.error.invalid');

        $this->buildAuthenticator(
            ceremony: $ceremony,
            writer: $writer,
        )->authenticate($this->buildRequest());
    }

    public function testAuthenticate(): void
    {
        $user = new User()->setEmail('john@example.com');

        $writer = $this->createMock(SymfonyUserWriter::class);
        $writer->expects($this->once())->method('save')->with($user);

        $symfonyUser = $this->createStub(UserInterface::class);
        $provider = $this->createMock(UserProviderInterface::class);
        $provider->expects($this->once())
            ->method('loadUserByIdentifier')
            ->with('john@example.com')
            ->willReturn($symfonyUser);

        $passport = $this->buildAuthenticator(
            ceremony: $this->buildCeremony($user),
            provider: $provider,
            writer: $writer,
        )->authenticate($this->buildRequest());

        $this->assertInstanceOf(SelfValidatingPassport::class, $passport);
        $this->assertSame('john@example.com', $passport->getBadge(UserBadge::class)?->getUserIdentifier());
        $this->assertInstanceOf(RememberMeBadge::class, $passport->getBadge(RememberMeBadge::class));
        $this->assertNull($passport->getBadge(CsrfTokenBadge::class));
        $this->assertSame($symfonyUser, $passport->getUser());
    }

    public function testAuthenticateWithCsrf(): void
    {
        $passport = $this->buildAuthenticator(
            ceremony: $this->buildCeremony(new User()->setEmail('john@example.com')),
            enableCsrf: true,
        )->authenticate(
            $this->buildRequest(['_passkey_credential' => '{"id":"foo"}', '_csrf_token' => 'token']),
        );

        $badge = $passport->getBadge(CsrfTokenBadge::class);
        $this->assertInstanceOf(CsrfTokenBadge::class, $badge);
        $this->assertSame('authenticate', $badge->getCsrfTokenId());
        $this->assertSame('token', $badge->getCsrfToken());
    }

    public function testCreateToken(): void
    {
        $symfonyUser = $this->createStub(UserInterface::class);
        $symfonyUser->method('getRoles')->willReturn(['ROLE_USER']);
        $symfonyUser->method('getUserIdentifier')->willReturn('john@example.com');

        $passport = new SelfValidatingPassport(new UserBadge('john@example.com', static fn () => $symfonyUser));

        $token = $this->buildAuthenticator()->createToken($passport, 'main');

        $this->assertInstanceOf(PasskeyToken::class, $token);
        $this->assertSame($symfonyUser, $token->getUser());
        $this->assertSame(['ROLE_USER'], $token->getRoleNames());
    }

    public function testOnAuthenticationSuccess(): void
    {
        $request = $this->buildRequest();
        $token = $this->createStub(TokenInterface::class);
        $response = new Response();

        $successHandler = $this->createMock(AuthenticationSuccessHandlerInterface::class);
        $successHandler->expects($this->once())
            ->method('onAuthenticationSuccess')
            ->with($request, $token)
            ->willReturn($response);

        $this->assertSame(
            $response,
            $this->buildAuthenticator(successHandler: $successHandler)->onAuthenticationSuccess($request, $token, 'main'),
        );
    }

    public function testOnAuthenticationFailure(): void
    {
        $request = $this->buildRequest();
        $exception = new AuthenticationException();
        $response = new Response();

        $failureHandler = $this->createMock(AuthenticationFailureHandlerInterface::class);
        $failureHandler->expects($this->once())
            ->method('onAuthenticationFailure')
            ->with($request, $exception)
            ->willReturn($response);

        $this->assertSame(
            $response,
            $this->buildAuthenticator(failureHandler: $failureHandler)->onAuthenticationFailure($request, $exception),
        );
    }
}
