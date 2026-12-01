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

namespace Teknoo\East\Common\WebAuthn;

use Cose\Algorithm\Manager as AlgorithmManager;
use DateTimeInterface;
use DomainException;
use ParagonIE\ConstantTime\Base64UrlSafe;
use SensitiveParameter;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Uid\Uuid;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Contracts\User\PasskeyOptionsStorageInterface;
use Teknoo\East\Common\Loader\UserLoader;
use Teknoo\East\Common\Object\Passkey;
use Teknoo\East\Common\Object\PasskeysAuth;
use Teknoo\East\Common\Object\User;
use Teknoo\East\Common\Query\User\UserByPasskeyCredentialIdQuery;
use Teknoo\East\Foundation\Time\DatesService;
use Teknoo\Recipe\Promise\Promise;
use Teknoo\Recipe\Promise\PromiseInterface;
use Throwable;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\TrustPath\EmptyTrustPath;

use function array_values;
use function random_bytes;
use function trim;

/**
 * Passkey ceremonies with the library `web-auth/webauthn-lib`. A passkey must verify the user and be discoverable.
 * The attestation `none` is the only accepted attestation. An empty relying party id disables the passkeys.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PasskeyCeremony implements PasskeyCeremonyInterface
{
    private const int CHALLENGE_LENGTH = 32;

    private const int USER_HANDLE_LENGTH = 32;

    /**
     * @param int<1, max> $timeout in milliseconds
     */
    public function __construct(
        private readonly PasskeyOptionsStorageInterface $storage,
        private readonly UserLoader $userLoader,
        private readonly SerializerInterface $serializer,
        private readonly AuthenticatorAttestationResponseValidator $attestationValidator,
        private readonly AuthenticatorAssertionResponseValidator $assertionValidator,
        private readonly AlgorithmManager $algorithmManager,
        private readonly DatesService $datesService,
        private readonly string $relyingPartyId,
        private readonly string $relyingPartyName,
        private readonly int $timeout,
        private readonly bool $preferRealDate = false,
    ) {
    }

    /**
     * @param PromiseInterface<string, mixed> $promise
     */
    private function keep(string $challenge, PublicKeyCredentialOptions $options, PromiseInterface $promise): void
    {
        $json = $this->serializer->serialize(
            $options,
            'json',
            [AbstractObjectNormalizer::SKIP_NULL_VALUES => true],
        );

        $this->storage->store(Base64UrlSafe::encodeUnpadded($challenge), $json);

        $promise->success($json);
    }

    public function prepareCreation(User $user, PromiseInterface $promise): PasskeyCeremonyInterface
    {
        if ('' === $this->relyingPartyId) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.not_configured', 404));

            return $this;
        }

        $userHandle = random_bytes(self::USER_HANDLE_LENGTH);
        $excludeCredentials = [];
        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        if ($passkeysAuth instanceof PasskeysAuth) {
            $userHandle = Base64UrlSafe::decodeNoPadding($passkeysAuth->getUserHandle());

            foreach ($passkeysAuth->getPasskeys() as $passkey) {
                $excludeCredentials[] = PublicKeyCredentialDescriptor::create(
                    type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                    id: Base64UrlSafe::decodeNoPadding($passkey->getCredentialId()),
                    transports: $passkey->getTransports(),
                );
            }
        }

        $parameters = [];
        foreach ($this->algorithmManager->list() as $algorithm) {
            $parameters[] = PublicKeyCredentialParameters::createPk($algorithm);
        }

        $displayName = trim((string) $user);
        if ('' === $displayName) {
            $displayName = $user->getEmail();
        }

        $challenge = random_bytes(self::CHALLENGE_LENGTH);
        $this->keep(
            $challenge,
            PublicKeyCredentialCreationOptions::create(
                rp: PublicKeyCredentialRpEntity::create(
                    name: $this->relyingPartyName,
                    id: $this->relyingPartyId,
                ),
                user: PublicKeyCredentialUserEntity::create(
                    name: $user->getEmail(),
                    id: $userHandle,
                    displayName: $displayName,
                ),
                challenge: $challenge,
                pubKeyCredParams: $parameters,
                authenticatorSelection: AuthenticatorSelectionCriteria::create(
                    userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                    residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
                ),
                attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
                excludeCredentials: $excludeCredentials,
                timeout: $this->timeout,
            ),
            $promise,
        );

        return $this;
    }

    /**
     * @param PromiseInterface<PublicKeyCredential, mixed> $promise
     */
    private function readCredential(string $credential, PromiseInterface $promise): void
    {
        try {
            $publicKeyCredential = $this->serializer->deserialize($credential, PublicKeyCredential::class, 'json');
        } catch (Throwable $error) {
            $promise->fail(
                new DomainException('teknoo.east.common.passkeys.error.invalid_credential', 400, $error)
            );

            return;
        }

        $promise->success($publicKeyCredential);
    }

    /**
     * @param PromiseInterface<string, mixed> $promise
     */
    private function takeOptions(string $challenge, PromiseInterface $promise): void
    {
        /** @var Promise<string, mixed, mixed> $optionsPromise */
        $optionsPromise = new Promise(
            static fn (string $options): PromiseInterface => $promise->success($options),
            static fn (#[SensitiveParameter] Throwable $error): PromiseInterface => $promise->fail(
                new DomainException('teknoo.east.common.passkeys.error.unknown_challenge', 403, $error)
            ),
            true,
            false,
        );

        $this->storage->take(Base64UrlSafe::encodeUnpadded($challenge), $optionsPromise);
    }

    /**
     * @param PromiseInterface<Passkey, mixed> $promise
     */
    private function addPasskey(
        User $user,
        string $name,
        AuthenticatorAttestationResponse $response,
        PublicKeyCredentialCreationOptions $options,
        CredentialRecord $credentialRecord,
        PromiseInterface $promise,
    ): void {
        $authenticatorData = $response->attestationObject->authData;
        $passkey = new Passkey(
            name: $name,
            credentialId: Base64UrlSafe::encodeUnpadded($credentialRecord->publicKeyCredentialId),
            publicKey: Base64UrlSafe::encodeUnpadded($credentialRecord->credentialPublicKey),
            counter: $credentialRecord->counter,
            transports: array_values($credentialRecord->transports),
            aaguid: $credentialRecord->aaguid->toRfc4122(),
            attestationType: $credentialRecord->attestationType,
            backupEligible: $authenticatorData->isBackupEligible(),
            backupStatus: $authenticatorData->isBackedUp(),
            uvInitialized: $authenticatorData->isUserVerified(),
        );

        $this->datesService->passMeTheDate($passkey->setCreatedAt(...), $this->preferRealDate);

        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        if (!$passkeysAuth instanceof PasskeysAuth) {
            $passkeysAuth = new PasskeysAuth(Base64UrlSafe::encodeUnpadded($options->user->id));
            $user->addAuthData($passkeysAuth);
        }

        try {
            $passkeysAuth->addPasskey($passkey);
        } catch (Throwable $error) {
            $promise->fail($error);

            return;
        }

        $promise->success($passkey);
    }

    /**
     * @param PromiseInterface<Passkey, mixed> $promise
     */
    private function checkAttestation(
        User $user,
        string $name,
        AuthenticatorAttestationResponse $response,
        string $options,
        PromiseInterface $promise,
    ): void {
        try {
            $creationOptions = $this->serializer->deserialize(
                $options,
                PublicKeyCredentialCreationOptions::class,
                'json',
            );

            $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
            if (
                $creationOptions->user->name !== $user->getEmail()
                || (
                    $passkeysAuth instanceof PasskeysAuth
                    && $passkeysAuth->getUserHandle() !== Base64UrlSafe::encodeUnpadded($creationOptions->user->id)
                )
            ) {
                throw new DomainException('teknoo.east.common.passkeys.error.invalid', 403);
            }

            $credentialRecord = $this->attestationValidator->check(
                $response,
                $creationOptions,
                $this->relyingPartyId,
            );
        } catch (Throwable $error) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.invalid', 403, $error));

            return;
        }

        //A credential is unique among all users: the unique index of the mapping is not always created
        /** @var Promise<User, mixed, mixed> $uniquePromise */
        $uniquePromise = new Promise(
            static fn (): PromiseInterface => $promise->fail(
                new DomainException('teknoo.east.common.passkeys.error.already_exists', 400)
            ),
            function (#[SensitiveParameter] Throwable $error) use (
                $user,
                $name,
                $response,
                $creationOptions,
                $credentialRecord,
                $promise,
            ): void {
                if (!$error instanceof DomainException) {
                    //A repository gives a DomainException when no user is found. Another error is a failure of the
                    //database
                    $promise->fail($error);

                    return;
                }

                $this->addPasskey($user, $name, $response, $creationOptions, $credentialRecord, $promise);
            },
            true,
            false,
        );

        $this->userLoader->fetch(
            new UserByPasskeyCredentialIdQuery(
                Base64UrlSafe::encodeUnpadded($credentialRecord->publicKeyCredentialId),
            ),
            $uniquePromise,
        );
    }

    public function register(
        User $user,
        string $name,
        string $credential,
        PromiseInterface $promise,
    ): PasskeyCeremonyInterface {
        if ('' === $this->relyingPartyId) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.not_configured', 404));

            return $this;
        }

        /** @var Promise<PublicKeyCredential, mixed, mixed> $credentialPromise */
        $credentialPromise = new Promise(
            function (PublicKeyCredential $publicKeyCredential) use ($user, $name, $promise): void {
                $response = $publicKeyCredential->response;
                if (!$response instanceof AuthenticatorAttestationResponse) {
                    $promise->fail(
                        new DomainException('teknoo.east.common.passkeys.error.invalid_credential', 400)
                    );

                    return;
                }

                /** @var Promise<string, mixed, mixed> $optionsPromise */
                $optionsPromise = new Promise(
                    fn (string $options) => $this->checkAttestation($user, $name, $response, $options, $promise),
                    static fn (#[SensitiveParameter] Throwable $error): PromiseInterface => $promise->fail($error),
                    true,
                    false,
                );

                $this->takeOptions($response->clientDataJSON->challenge, $optionsPromise);
            },
            static fn (#[SensitiveParameter] Throwable $error): PromiseInterface => $promise->fail($error),
            true,
            false,
        );

        $this->readCredential($credential, $credentialPromise);

        return $this;
    }

    public function prepareRequest(PromiseInterface $promise): PasskeyCeremonyInterface
    {
        if ('' === $this->relyingPartyId) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.not_configured', 404));

            return $this;
        }

        $challenge = random_bytes(self::CHALLENGE_LENGTH);
        $this->keep(
            $challenge,
            PublicKeyCredentialRequestOptions::create(
                challenge: $challenge,
                rpId: $this->relyingPartyId,
                allowCredentials: [],
                userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                timeout: $this->timeout,
            ),
            $promise,
        );

        return $this;
    }

    /**
     * @param PromiseInterface<User, mixed> $promise
     */
    private function checkAssertion(
        User $user,
        string $credentialId,
        AuthenticatorAssertionResponse $response,
        PublicKeyCredentialRequestOptions $requestOptions,
        PromiseInterface $promise,
    ): void {
        $passkeysAuth = $user->getOneAuthData(PasskeysAuth::class);
        if (!$passkeysAuth instanceof PasskeysAuth) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.invalid', 403));

            return;
        }

        $passkey = $passkeysAuth->getPasskey($credentialId);
        if (!$passkey instanceof Passkey) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.invalid', 403));

            return;
        }

        try {
            $credentialRecord = $this->assertionValidator->check(
                CredentialRecord::create(
                    publicKeyCredentialId: Base64UrlSafe::decodeNoPadding($passkey->getCredentialId()),
                    type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                    transports: $passkey->getTransports(),
                    attestationType: $passkey->getAttestationType(),
                    trustPath: EmptyTrustPath::create(),
                    aaguid: Uuid::fromString($passkey->getAaguid()),
                    credentialPublicKey: Base64UrlSafe::decodeNoPadding($passkey->getPublicKey()),
                    userHandle: Base64UrlSafe::decodeNoPadding($passkeysAuth->getUserHandle()),
                    counter: $passkey->getCounter(),
                    backupEligible: $passkey->isBackupEligible(),
                    backupStatus: $passkey->isBackedUp(),
                    uvInitialized: $passkey->isUvInitialized(),
                ),
                $response,
                $requestOptions,
                $this->relyingPartyId,
                null,
            );
        } catch (Throwable $error) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.invalid', 403, $error));

            return;
        }

        $passkey->setCounter($credentialRecord->counter);
        $passkey->setBackupStatus(true === $credentialRecord->backupStatus);
        $passkey->setUvInitialized(true === $credentialRecord->uvInitialized);
        $this->datesService->passMeTheDate(
            static fn (DateTimeInterface $now): Passkey => $passkey->setLastUsedAt($now),
            $this->preferRealDate,
        );

        $promise->success($user);
    }

    /**
     * @param PromiseInterface<User, mixed> $promise
     */
    private function loadUser(
        PublicKeyCredential $publicKeyCredential,
        AuthenticatorAssertionResponse $response,
        string $options,
        PromiseInterface $promise,
    ): void {
        try {
            $requestOptions = $this->serializer->deserialize(
                $options,
                PublicKeyCredentialRequestOptions::class,
                'json',
            );
        } catch (Throwable $error) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.invalid', 403, $error));

            return;
        }

        $credentialId = Base64UrlSafe::encodeUnpadded($publicKeyCredential->rawId);

        /** @var Promise<User, mixed, mixed> $userPromise */
        $userPromise = new Promise(
            fn (User $user) => $this->checkAssertion($user, $credentialId, $response, $requestOptions, $promise),
            static function (#[SensitiveParameter] Throwable $error) use ($promise): void {
                if (!$error instanceof DomainException) {
                    //A repository gives a DomainException when no user is found. Another error is a failure of the
                    //database
                    $promise->fail($error);

                    return;
                }

                $promise->fail(new DomainException('teknoo.east.common.passkeys.error.invalid', 403, $error));
            },
            true,
            false,
        );

        $this->userLoader->fetch(new UserByPasskeyCredentialIdQuery($credentialId), $userPromise);
    }

    public function check(string $credential, PromiseInterface $promise): PasskeyCeremonyInterface
    {
        if ('' === $this->relyingPartyId) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.not_configured', 404));

            return $this;
        }

        /** @var Promise<PublicKeyCredential, mixed, mixed> $credentialPromise */
        $credentialPromise = new Promise(
            function (PublicKeyCredential $publicKeyCredential) use ($promise): void {
                $response = $publicKeyCredential->response;
                if (!$response instanceof AuthenticatorAssertionResponse) {
                    $promise->fail(
                        new DomainException('teknoo.east.common.passkeys.error.invalid_credential', 400)
                    );

                    return;
                }

                /** @var Promise<string, mixed, mixed> $optionsPromise */
                $optionsPromise = new Promise(
                    fn (string $options) => $this->loadUser($publicKeyCredential, $response, $options, $promise),
                    static fn (#[SensitiveParameter] Throwable $error): PromiseInterface => $promise->fail($error),
                    true,
                    false,
                );

                $this->takeOptions($response->clientDataJSON->challenge, $optionsPromise);
            },
            static fn (#[SensitiveParameter] Throwable $error): PromiseInterface => $promise->fail($error),
            true,
            false,
        );

        $this->readCredential($credential, $credentialPromise);

        return $this;
    }
}
