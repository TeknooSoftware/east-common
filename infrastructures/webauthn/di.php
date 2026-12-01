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
use Cose\Algorithm\Signature\ECDSA\ES256;
use Cose\Algorithm\Signature\EdDSA\EdDSA;
use Cose\Algorithm\Signature\RSA\RS256;
use DomainException;
use Psr\Container\ContainerInterface;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Contracts\User\PasskeyOptionsStorageInterface;
use Teknoo\East\Common\Loader\UserLoader;
use Teknoo\East\Foundation\Time\DatesService;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\Denormalizer\WebauthnSerializerFactory;

use function DI\get;
use function is_iterable;
use function is_string;

return [
    'teknoo.east.common.passkeys.timeout' => 300000,
    'teknoo.east.common.passkeys.prefer_real_date' => false,

    PasskeyCeremonyInterface::class => get(PasskeyCeremony::class),
    PasskeyCeremony::class => static function (ContainerInterface $container): PasskeyCeremony {
        $relyingPartyId = $container->get('teknoo.east.common.passkeys.rp_id');
        $relyingPartyName = $container->get('teknoo.east.common.passkeys.rp_name');
        $configuredOrigins = $container->get('teknoo.east.common.passkeys.allowed_origins');

        if (!is_string($relyingPartyId) || !is_string($relyingPartyName) || !is_iterable($configuredOrigins)) {
            throw new DomainException(
                'teknoo.east.common.passkeys.rp_id and teknoo.east.common.passkeys.rp_name must be strings, '
                . 'teknoo.east.common.passkeys.allowed_origins must be a list',
                500,
            );
        }

        $allowedOrigins = [];
        foreach ($configuredOrigins as $origin) {
            if (is_string($origin) && '' !== $origin) {
                $allowedOrigins[] = $origin;
            }
        }

        //Without allowed origins, only `https://<relying party id>` is accepted
        if ([] === $allowedOrigins) {
            $allowedOrigins = [$relyingPartyId];
        }

        $algorithmManager = AlgorithmManager::create()->add(ES256::create());
        if (EdDSA::isSupported()) {
            $algorithmManager->add(new EdDSA());
        }

        $algorithmManager->add(RS256::create());

        $attestationManager = AttestationStatementSupportManager::create([
            NoneAttestationStatementSupport::create(),
        ]);

        $ceremonyFactory = new CeremonyStepManagerFactory();
        $ceremonyFactory->setAllowedOrigins($allowedOrigins);
        $ceremonyFactory->setAlgorithmManager($algorithmManager);
        $ceremonyFactory->setAttestationStatementSupportManager($attestationManager);

        /** @var PasskeyOptionsStorageInterface $storage */
        $storage = $container->get(PasskeyOptionsStorageInterface::class);
        /** @var UserLoader $userLoader */
        $userLoader = $container->get(UserLoader::class);
        /** @var DatesService $datesService */
        $datesService = $container->get(DatesService::class);
        /** @var int<1, max> $timeout */
        $timeout = $container->get('teknoo.east.common.passkeys.timeout');
        /** @var bool $preferRealDate */
        $preferRealDate = $container->get('teknoo.east.common.passkeys.prefer_real_date');

        return new PasskeyCeremony(
            storage: $storage,
            userLoader: $userLoader,
            serializer: new WebauthnSerializerFactory($attestationManager)->create(),
            attestationValidator: AuthenticatorAttestationResponseValidator::create(
                $ceremonyFactory->creationCeremony()
            ),
            assertionValidator: AuthenticatorAssertionResponseValidator::create(
                $ceremonyFactory->requestCeremony()
            ),
            algorithmManager: $algorithmManager,
            datesService: $datesService,
            relyingPartyId: $relyingPartyId,
            relyingPartyName: $relyingPartyName,
            timeout: $timeout,
            preferRealDate: $preferRealDate,
        );
    },
];
