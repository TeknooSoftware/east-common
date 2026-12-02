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

namespace Teknoo\East\CommonBundle\Security\Authenticator;

use Closure;
use DomainException;
use SensitiveParameter;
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
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\HttpUtils;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Object\User;
use Teknoo\East\CommonBundle\Security\Authentication\Token\PasskeyToken;
use Teknoo\East\CommonBundle\Writer\SymfonyUserWriter;
use Teknoo\Recipe\Promise\Promise;
use Throwable;

/**
 * Symfony authenticator for a sign in with a passkey, without email and without password. It reads the answer of the
 * browser in the form posted to its check path. Its token is a `PasskeyToken`.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PasskeyAuthenticator extends AbstractAuthenticator
{
    /**
     * @param Closure(): PasskeyCeremonyInterface $ceremony built only to check a sign in, not on each request
     * @param UserProviderInterface<UserInterface> $userProvider
     */
    public function __construct(
        private readonly Closure $ceremony,
        private readonly UserProviderInterface $userProvider,
        private readonly AuthenticationSuccessHandlerInterface $successHandler,
        private readonly AuthenticationFailureHandlerInterface $failureHandler,
        private readonly HttpUtils $httpUtils,
        private readonly SymfonyUserWriter $userWriter,
        private readonly string $checkPath = '/passkey/check',
        private readonly string $credentialParameter = '_passkey_credential',
        private readonly bool $enableCsrf = false,
        private readonly string $csrfParameter = '_csrf_token',
        private readonly string $csrfTokenId = 'authenticate',
    ) {
    }

    public function supports(Request $request): bool
    {
        return $request->isMethod('POST')
            && $this->httpUtils->checkRequestPath($request, $this->checkPath);
    }

    public function authenticate(Request $request): Passport
    {
        $credential = $request->getPayload()->getString($this->credentialParameter);
        if ('' === $credential) {
            throw new CustomUserMessageAuthenticationException('teknoo.east.common.passkeys.error.missing');
        }

        /** @var Promise<User, Passport, mixed> $promise */
        $promise = new Promise(
            function (User $user) use ($request): Passport {
                //The counter and the date of the last use of the passkey changed
                $this->userWriter->save($user);

                $badges = [new RememberMeBadge()];
                if ($this->enableCsrf) {
                    $badges[] = new CsrfTokenBadge(
                        $this->csrfTokenId,
                        $request->getPayload()->getString($this->csrfParameter),
                    );
                }

                return new SelfValidatingPassport(
                    new UserBadge($user->getEmail(), $this->userProvider->loadUserByIdentifier(...)),
                    $badges,
                );
            },
            static function (#[SensitiveParameter] Throwable $error): never {
                //A DomainException is a refusal of the ceremony. Another error is a failure of the database
                if ($error instanceof DomainException) {
                    throw new CustomUserMessageAuthenticationException(
                        'teknoo.east.common.passkeys.error.invalid',
                        [],
                        0,
                        $error,
                    );
                }

                throw new AuthenticationServiceException('teknoo.east.common.passkeys.error.unavailable', 0, $error);
            },
        );

        ($this->ceremony)()->check($credential, $promise);

        return $promise->fetchResult()
            ?? throw new CustomUserMessageAuthenticationException('teknoo.east.common.passkeys.error.invalid');
    }

    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        $user = $passport->getUser();

        return new PasskeyToken($user, $firewallName, $user->getRoles());
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return $this->successHandler->onAuthenticationSuccess($request, $token);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return $this->failureHandler->onAuthenticationFailure($request, $exception);
    }
}
