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

use DateTimeInterface;
use Teknoo\East\Common\Contracts\User\AuthDataInterface;

/**
 * Passkey of a user, kept in a `PasskeysAuth`. Its binary values are encoded in base64url.
 * The values of the credential do not change after the registration. A sign in updates the counter and the dates.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class Passkey implements AuthDataInterface
{
    private string $name = '';

    private string $credentialId = '';

    private string $publicKey = '';

    private int $counter = 0;

    /**
     * @var array<int, string>
     */
    private array $transports = [];

    private string $aaguid = '';

    private string $attestationType = '';

    private bool $backupEligible = false;

    private bool $backupStatus = false;

    private bool $uvInitialized = false;

    private ?DateTimeInterface $createdAt = null;

    private ?DateTimeInterface $lastUsedAt = null;

    /**
     * @param array<int, string> $transports
     */
    public function __construct(
        string $name = '',
        string $credentialId = '',
        string $publicKey = '',
        int $counter = 0,
        array $transports = [],
        string $aaguid = '',
        string $attestationType = '',
        bool $backupEligible = false,
        bool $backupStatus = false,
        bool $uvInitialized = false,
        ?DateTimeInterface $createdAt = null,
        ?DateTimeInterface $lastUsedAt = null,
    ) {
        $this->name = $name;
        $this->credentialId = $credentialId;
        $this->publicKey = $publicKey;
        $this->counter = $counter;
        $this->transports = $transports;
        $this->aaguid = $aaguid;
        $this->attestationType = $attestationType;
        $this->backupEligible = $backupEligible;
        $this->backupStatus = $backupStatus;
        $this->uvInitialized = $uvInitialized;
        $this->createdAt = $createdAt;
        $this->lastUsedAt = $lastUsedAt;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): Passkey
    {
        if ('' === $this->name) {
            $this->name = $name;
        }

        return $this;
    }

    public function getCredentialId(): string
    {
        return $this->credentialId;
    }

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    public function getCounter(): int
    {
        return $this->counter;
    }

    public function setCounter(int $counter): Passkey
    {
        $this->counter = $counter;

        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getTransports(): array
    {
        return $this->transports;
    }

    public function getAaguid(): string
    {
        return $this->aaguid;
    }

    public function getAttestationType(): string
    {
        return $this->attestationType;
    }

    public function isBackupEligible(): bool
    {
        return $this->backupEligible;
    }

    public function isBackedUp(): bool
    {
        return $this->backupStatus;
    }

    public function setBackupStatus(bool $backupStatus): Passkey
    {
        $this->backupStatus = $backupStatus;

        return $this;
    }

    public function isUvInitialized(): bool
    {
        return $this->uvInitialized;
    }

    public function setUvInitialized(bool $uvInitialized): Passkey
    {
        $this->uvInitialized = $uvInitialized;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?DateTimeInterface $createdAt): Passkey
    {
        if (null === $this->createdAt) {
            $this->createdAt = $createdAt;
        }

        return $this;
    }

    public function getLastUsedAt(): ?DateTimeInterface
    {
        return $this->lastUsedAt;
    }

    public function setLastUsedAt(?DateTimeInterface $lastUsedAt): Passkey
    {
        $this->lastUsedAt = $lastUsedAt;

        return $this;
    }
}
