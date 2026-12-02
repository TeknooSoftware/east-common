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

namespace Teknoo\East\CommonBundle\Provider;

use ReflectionClass;
use ReflectionException;
use Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface as GoogleTwoFactorInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface as TotpTwoFactorInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Teknoo\East\Common\Loader\UserLoader;
use Teknoo\East\Common\Object\PasskeysAuth;
use Teknoo\East\Common\Object\TOTPAuth;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\Query\User\UserByEmailQuery;
use Teknoo\East\CommonBundle\Object\PasskeyAuthenticatedUser;
use Teknoo\East\CommonBundle\Object\TOTP\GoogleAuthPasskeyAuthenticatedUser;
use Teknoo\East\CommonBundle\Object\TOTP\TOTPPasskeyAuthenticatedUser;
use Teknoo\East\CommonBundle\Provider\Exception\MissingUserException;
use Teknoo\Recipe\Promise\Promise;

use function interface_exists;

/**
 * Symfony user provider for the users signed in with a passkey, with or without TOTP. A user without passkeys is
 * not available.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 *
 * @implements UserProviderInterface<PasskeyAuthenticatedUser>
 */
class PasskeyAuthenticatedUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserLoader $loader,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        return $this->fetchUserByUsername($identifier);
    }

    protected function fetchUserByUsername(string $username): PasskeyAuthenticatedUser
    {
        /** @var Promise<User, PasskeyAuthenticatedUser, mixed> $promise */
        $promise = new Promise(static function (User $user): ?PasskeyAuthenticatedUser {
            $totpAuth = null;
            $passkeysAuth = null;

            foreach ($user->getAuthData() as $authData) {
                if ($authData instanceof TOTPAuth) {
                    $totpAuth = $authData;
                }

                if ($authData instanceof PasskeysAuth) {
                    $passkeysAuth = $authData;
                }
            }

            if (null === $passkeysAuth) {
                return null;
            }

            if (
                $totpAuth instanceof TOTPAuth
                && (
                    interface_exists(GoogleTwoFactorInterface::class)
                    || interface_exists(TotpTwoFactorInterface::class)
                )
            ) {
                if (
                    interface_exists(GoogleTwoFactorInterface::class)
                    && TOTPAuth::PROVIDER_GOOGLE_AUTHENTICATOR === $totpAuth->getProvider()
                ) {
                    $user = new GoogleAuthPasskeyAuthenticatedUser(
                        $user,
                        $passkeysAuth,
                    );
                } else {
                    $user = new TOTPPasskeyAuthenticatedUser(
                        $user,
                        $passkeysAuth,
                    );
                }

                return $user->setTOTPAuth($totpAuth);
            }

            return new PasskeyAuthenticatedUser($user, $passkeysAuth);
        });

        $this->loader->fetch(
            new UserByEmailQuery($username),
            $promise,
        );

        $loadedUser = $promise->fetchResult();
        if (!$loadedUser instanceof PasskeyAuthenticatedUser) {
            throw new UserNotFoundException();
        }

        return $loadedUser;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if ($user instanceof PasskeyAuthenticatedUser) {
            return $this->fetchUserByUsername($user->getUserIdentifier());
        }

        throw new MissingUserException(
            "{$user->getUserIdentifier()} is not available with the provider " . self::class,
        );
    }

    /**
     * @param class-string<PasskeyAuthenticatedUser> $class
     * @throws ReflectionException
     */
    public function supportsClass($class): bool
    {
        return PasskeyAuthenticatedUser::class === $class
            || new ReflectionClass($class)->isSubclassOf(PasskeyAuthenticatedUser::class);
    }
}
