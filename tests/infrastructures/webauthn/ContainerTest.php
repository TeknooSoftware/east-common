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

namespace Teknoo\Tests\East\Common\WebAuthn;

use ArrayObject;
use DI\Container;
use DI\ContainerBuilder;
use DomainException;
use PHPUnit\Framework\TestCase;
use Teknoo\East\Common\Contracts\DBSource\Repository\UserRepositoryInterface;
use Teknoo\East\Common\Contracts\User\PasskeyCeremonyInterface;
use Teknoo\East\Common\Contracts\User\PasskeyOptionsStorageInterface;
use Teknoo\East\Common\Loader\UserLoader;
use Teknoo\East\Common\WebAuthn\PasskeyCeremony;
use Teknoo\East\Foundation\Time\DatesService;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class ContainerTest extends TestCase
{
    /**
     * @param array<string, mixed> $parameters
     */
    private function buildContainer(array $parameters): Container
    {
        $containerDefinition = new ContainerBuilder();
        $containerDefinition->addDefinitions(__DIR__ . '/../../../infrastructures/webauthn/di.php');
        $containerDefinition->addDefinitions([
            PasskeyOptionsStorageInterface::class => $this->createStub(PasskeyOptionsStorageInterface::class),
            UserLoader::class => new UserLoader($this->createStub(UserRepositoryInterface::class)),
            DatesService::class => new DatesService(),
            ...$parameters,
        ]);

        return $containerDefinition->build();
    }

    public function testDefaultValues(): void
    {
        $container = $this->buildContainer([]);

        $this->assertSame(300000, $container->get('teknoo.east.common.passkeys.timeout'));
        $this->assertFalse($container->get('teknoo.east.common.passkeys.prefer_real_date'));
    }

    public function testPasskeyCeremony(): void
    {
        $container = $this->buildContainer([
            'teknoo.east.common.passkeys.rp_id' => 'example.com',
            'teknoo.east.common.passkeys.rp_name' => 'Example',
            'teknoo.east.common.passkeys.allowed_origins' => new ArrayObject(['https://example.com']),
        ]);

        $this->assertInstanceOf(PasskeyCeremony::class, $container->get(PasskeyCeremonyInterface::class));
        $this->assertInstanceOf(PasskeyCeremony::class, $container->get(PasskeyCeremony::class));
    }

    public function testPasskeyCeremonyWithoutAllowedOrigins(): void
    {
        $container = $this->buildContainer([
            'teknoo.east.common.passkeys.rp_id' => 'example.com',
            'teknoo.east.common.passkeys.rp_name' => 'Example',
            'teknoo.east.common.passkeys.allowed_origins' => [],
        ]);

        $this->assertInstanceOf(PasskeyCeremony::class, $container->get(PasskeyCeremonyInterface::class));
    }

    public function testPasskeyCeremonyWithAWrongConfiguration(): void
    {
        $container = $this->buildContainer([
            'teknoo.east.common.passkeys.rp_id' => 'example.com',
            'teknoo.east.common.passkeys.rp_name' => 'Example',
            'teknoo.east.common.passkeys.allowed_origins' => 'https://example.com',
        ]);

        $this->expectException(DomainException::class);
        $container->get(PasskeyCeremonyInterface::class);
    }
}
