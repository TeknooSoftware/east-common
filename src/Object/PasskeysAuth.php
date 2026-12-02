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

namespace Teknoo\East\Common\Object;

use ArrayAccess;
use DomainException;
use RuntimeException;
use Teknoo\East\Common\Contracts\User\AuthDataInterface;

use function is_array;

/**
 * Passkeys of a user, to sign in without a password. The user handle identifies the user for the
 * authenticators. It is random and does not change.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PasskeysAuth implements AuthDataInterface
{
    //Constructor promoted properties are not defined when object is created without calling constructor
    //(like with doctrine)

    private string $type = self::class;

    private string $userHandle = '';

    /**
     * @var iterable<Passkey>
     */
    private iterable $passkeys = [];

    /**
     * @param iterable<Passkey> $passkeys
     */
    public function __construct(
        string $userHandle = '',
        iterable $passkeys = [],
    ) {
        $this->userHandle = $userHandle;
        $this->passkeys = $passkeys;
    }

    public function getUserHandle(): string
    {
        return $this->userHandle;
    }

    /**
     * @return iterable<Passkey>
     */
    public function getPasskeys(): iterable
    {
        return $this->passkeys;
    }

    public function getPasskey(string $credentialId): ?Passkey
    {
        foreach ($this->passkeys as $existingPasskey) {
            if ($existingPasskey->getCredentialId() === $credentialId) {
                return $existingPasskey;
            }
        }

        return null;
    }

    public function addPasskey(Passkey $passkey): self
    {
        $credentialId = $passkey->getCredentialId();
        foreach ($this->passkeys as $existingPasskey) {
            if ($existingPasskey->getCredentialId() === $credentialId) {
                throw new DomainException('teknoo.east.common.passkeys.error.already_exists', 400);
            }
        }

        if (!is_array($this->passkeys) && !$this->passkeys instanceof ArrayAccess) {
            throw new RuntimeException('teknoo.east.common.passkeys.error.list_not_accessible', 500);
        }

        $this->passkeys[] = $passkey;

        return $this;
    }

    public function removePasskey(string $credentialId): self
    {
        $filteredPasskeys = [];
        foreach ($this->passkeys as $passkey) {
            if ($passkey->getCredentialId() !== $credentialId) {
                $filteredPasskeys[] = $passkey;
            }
        }

        $this->passkeys = $filteredPasskeys;

        return $this;
    }
}
