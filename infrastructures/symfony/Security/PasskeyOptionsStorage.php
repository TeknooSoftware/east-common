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

namespace Teknoo\East\CommonBundle\Security;

use DateTimeInterface;
use DomainException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Teknoo\East\Common\Contracts\User\PasskeyOptionsStorageInterface;
use Teknoo\East\Foundation\Time\DatesService;
use Teknoo\Recipe\Promise\PromiseInterface;

use function array_slice;
use function is_array;
use function is_int;
use function is_string;

/**
 * Keeps the options of the passkey ceremonies in the Symfony session, during a limited time.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PasskeyOptionsStorage implements PasskeyOptionsStorageInterface
{
    private const string SESSION_KEY = 'teknoo_east_common_passkeys_options';

    private const int MAX_OPTIONS = 10;

    /**
     * @param int<1, max> $lifetime in seconds
     */
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly DatesService $datesService,
        private readonly int $lifetime,
        private readonly bool $preferRealDate = false,
    ) {
    }

    public function store(string $challenge, string $options): PasskeyOptionsStorageInterface
    {
        $session = $this->requestStack->getSession();

        $this->datesService->passMeTheDate(
            function (DateTimeInterface $now) use ($session, $challenge, $options): void {
                $kept = [];
                $stored = $session->get(self::SESSION_KEY, []);
                if (is_array($stored)) {
                    foreach ($stored as $key => $item) {
                        if (is_array($item) && is_int($item['expires_at'] ?? null)) {
                            if ($item['expires_at'] > $now->getTimestamp()) {
                                $kept[$key] = $item;
                            }
                        }
                    }
                }

                $kept[$challenge] = [
                    'options' => $options,
                    'expires_at' => $now->getTimestamp() + $this->lifetime,
                ];

                $session->set(self::SESSION_KEY, array_slice($kept, -self::MAX_OPTIONS, null, true));
            },
            $this->preferRealDate,
        );

        return $this;
    }

    public function take(string $challenge, PromiseInterface $promise): PasskeyOptionsStorageInterface
    {
        try {
            $session = $this->requestStack->getSession();
        } catch (SessionNotFoundException $error) {
            $promise->fail($error);

            return $this;
        }

        $stored = $session->get(self::SESSION_KEY, []);
        if (!is_array($stored) || !is_array($stored[$challenge] ?? null)) {
            $promise->fail(new DomainException('teknoo.east.common.passkeys.error.unknown_challenge', 403));

            return $this;
        }

        $item = $stored[$challenge];
        unset($stored[$challenge]);
        $session->set(self::SESSION_KEY, $stored);

        $this->datesService->passMeTheDate(
            static function (DateTimeInterface $now) use ($item, $promise): void {
                $options = $item['options'] ?? null;
                $expiresAt = $item['expires_at'] ?? null;
                if (!is_string($options) || !is_int($expiresAt) || $expiresAt <= $now->getTimestamp()) {
                    $promise->fail(new DomainException('teknoo.east.common.passkeys.error.unknown_challenge', 403));

                    return;
                }

                $promise->success($options);
            },
            $this->preferRealDate,
        );

        return $this;
    }
}
