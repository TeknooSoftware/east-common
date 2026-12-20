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

namespace Teknoo\East\CommonBundle\Object;

use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Teknoo\East\Common\Object\StoredPassword;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\Object\User as BaseUser;

use function array_unique;
use function array_values;
use function hash;
use function is_array;
use function iterator_to_array;

/**
 * Abstract Symfony user implentation to wrap a East Common user instance
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
abstract class AbstractUser implements
    UserInterface,
    EquatableInterface
{
    /**
     * @var array<string>
     */
    private array $additionalRoles = [];

    public function __construct(
        private readonly BaseUser $user,
    ) {
    }

    /**
     * Roles that Symfony adds to the roles of the wrapped user. The wrapped user, which the application saves, does not
     * get them. A second call replaces the roles of the first one.
     *
     * @param array<string> $roles
     */
    public function setAdditionalRoles(array $roles): self
    {
        $this->additionalRoles = $roles;

        return $this;
    }

    /**
     * @return array<string>
     */
    public function getRoles(): array
    {
        $roles = $this->user->getRoles();
        if (!is_array($roles)) {
            $roles = iterator_to_array($roles);
        }

        return array_values(array_unique([...$roles, ...$this->additionalRoles]));
    }

    public function getUserIdentifier(): string
    {
        return $this->user->getUserIdentifier();
    }

    public function getEmail(): string
    {
        return $this->user->getEmail();
    }

    public function getHash(): string
    {
        return hash('sha256', $this->getEmail());
    }

    public function getWrappedUser(): User
    {
        return $this->user;
    }

    public function isEqualTo(UserInterface $user): bool
    {
        return $user instanceof self &&  $user->getUserIdentifier() === $this->getUserIdentifier();
    }

    public function eraseCredentials(): void
    {
        if (($authData = $this->getWrappedUser()->getOneAuthData(StoredPassword::class)) instanceof StoredPassword) {
            $authData->eraseCredentials();
        }
    }
}
