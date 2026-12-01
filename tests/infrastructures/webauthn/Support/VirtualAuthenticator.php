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

namespace Teknoo\Tests\East\Common\WebAuthn\Support;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;
use ParagonIE\ConstantTime\Base64UrlSafe;
use RuntimeException;

use function hash;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function openssl_pkey_get_details;
use function openssl_pkey_new;
use function openssl_sign;
use function pack;
use function random_bytes;
use function str_pad;
use function strlen;

use const JSON_THROW_ON_ERROR;
use const OPENSSL_ALGO_SHA256;
use const OPENSSL_KEYTYPE_EC;
use const STR_PAD_LEFT;

/**
 * Software authenticator for the tests, with a P-256 key pair. It answers the options of a ceremony without a
 * browser. Its flags, its origin and its counter can change, to test the refusals.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class VirtualAuthenticator
{
    private const int FLAG_UP = 0b00000001;

    private const int FLAG_UV = 0b00000100;

    private const int FLAG_BE = 0b00001000;

    private const int FLAG_BS = 0b00010000;

    private const int FLAG_AT = 0b01000000;

    private OpenSSLAsymmetricKey $privateKey;

    private string $credentialId;

    private string $userHandle = '';

    public function __construct(
        private string $origin,
        private bool $userVerified = true,
        private int $counter = 0,
        private ?string $relyingPartyId = null,
        private bool $wrongSignature = false,
    ) {
        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);

        if (!$key instanceof OpenSSLAsymmetricKey) {
            throw new RuntimeException('Unable to create the key pair of the virtual authenticator', 500);
        }

        $this->privateKey = $key;
        $this->credentialId = random_bytes(32);
    }

    public function setOrigin(string $origin): self
    {
        $this->origin = $origin;

        return $this;
    }

    public function setUserVerified(bool $userVerified): self
    {
        $this->userVerified = $userVerified;

        return $this;
    }

    public function setCounter(int $counter): self
    {
        $this->counter = $counter;

        return $this;
    }

    public function setRelyingPartyId(?string $relyingPartyId): self
    {
        $this->relyingPartyId = $relyingPartyId;

        return $this;
    }

    public function setWrongSignature(bool $wrongSignature): self
    {
        $this->wrongSignature = $wrongSignature;

        return $this;
    }

    public function setUserHandle(string $userHandle): self
    {
        $this->userHandle = $userHandle;

        return $this;
    }

    public function getCredentialId(): string
    {
        return Base64UrlSafe::encodeUnpadded($this->credentialId);
    }

    public function getPublicKey(): string
    {
        return Base64UrlSafe::encodeUnpadded($this->cosePublicKey());
    }

    public function getUserHandle(): string
    {
        return Base64UrlSafe::encodeUnpadded($this->userHandle);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeOptions(string $options): array
    {
        $decoded = json_decode($options, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid options', 500);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function flags(bool $withAttestedData): string
    {
        $flags = self::FLAG_UP | self::FLAG_BE | self::FLAG_BS;
        if ($this->userVerified) {
            $flags |= self::FLAG_UV;
        }

        if ($withAttestedData) {
            $flags |= self::FLAG_AT;
        }

        return pack('C', $flags);
    }

    private function cosePublicKey(): string
    {
        $details = openssl_pkey_get_details($this->privateKey);
        if (!is_array($details) || !isset($details['ec']['x'], $details['ec']['y'])) {
            throw new RuntimeException('Unable to read the public key of the virtual authenticator', 500);
        }

        /** @var array{ec: array{x: string, y: string}} $details */
        return (string) MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7))
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1))
            ->add(
                NegativeIntegerObject::create(-2),
                ByteStringObject::create(str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)),
            )
            ->add(
                NegativeIntegerObject::create(-3),
                ByteStringObject::create(str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT)),
            );
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode(
            [
                'type' => $type,
                'challenge' => $challenge,
                'origin' => $this->origin,
                'crossOrigin' => false,
            ],
            JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Answers to the options of a registration (`navigator.credentials.create()`), with the JSON of the browser.
     */
    public function create(string $options): string
    {
        $decoded = $this->decodeOptions($options);
        $challenge = $decoded['challenge'] ?? '';
        $rp = $decoded['rp'] ?? [];
        $user = $decoded['user'] ?? [];
        if (!is_string($challenge) || !is_array($rp) || !is_array($user) || !is_string($user['id'] ?? null)) {
            throw new RuntimeException('Invalid options of registration', 500);
        }

        $rpId = $this->relyingPartyId ?? $rp['id'] ?? '';
        if (!is_string($rpId)) {
            throw new RuntimeException('Invalid relying party', 500);
        }

        $this->userHandle = Base64UrlSafe::decodeNoPadding($user['id']);

        $authData = hash('sha256', $rpId, true)
            . $this->flags(true)
            . pack('N', $this->counter)
            . str_pad('', 16, "\0")
            . pack('n', strlen($this->credentialId))
            . $this->credentialId
            . $this->cosePublicKey();

        $attestationObject = (string) MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authData));

        return json_encode(
            [
                'id' => $this->getCredentialId(),
                'rawId' => $this->getCredentialId(),
                'type' => 'public-key',
                'response' => [
                    'clientDataJSON' => Base64UrlSafe::encodeUnpadded($this->clientData('webauthn.create', $challenge)),
                    'attestationObject' => Base64UrlSafe::encodeUnpadded($attestationObject),
                    'transports' => ['internal'],
                ],
                'clientExtensionResults' => [],
            ],
            JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Answers to the options of a sign in (`navigator.credentials.get()`), with the JSON of the browser.
     */
    public function get(string $options): string
    {
        $decoded = $this->decodeOptions($options);
        $challenge = $decoded['challenge'] ?? '';
        $rpId = $this->relyingPartyId ?? $decoded['rpId'] ?? '';
        if (!is_string($challenge) || !is_string($rpId)) {
            throw new RuntimeException('Invalid options of sign in', 500);
        }

        $clientData = $this->clientData('webauthn.get', $challenge);
        $authData = hash('sha256', $rpId, true)
            . $this->flags(false)
            . pack('N', $this->counter);

        $signature = '';
        openssl_sign($authData . hash('sha256', $clientData, true), $signature, $this->privateKey, OPENSSL_ALGO_SHA256);
        if ($this->wrongSignature) {
            $signedData = $authData . hash('sha256', $clientData . 'wrong', true);
            openssl_sign($signedData, $signature, $this->privateKey, OPENSSL_ALGO_SHA256);
        }

        /** @var string $signature */
        return json_encode(
            [
                'id' => $this->getCredentialId(),
                'rawId' => $this->getCredentialId(),
                'type' => 'public-key',
                'response' => [
                    'clientDataJSON' => Base64UrlSafe::encodeUnpadded($clientData),
                    'authenticatorData' => Base64UrlSafe::encodeUnpadded($authData),
                    'signature' => Base64UrlSafe::encodeUnpadded($signature),
                    'userHandle' => Base64UrlSafe::encodeUnpadded($this->userHandle),
                ],
                'clientExtensionResults' => [],
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
