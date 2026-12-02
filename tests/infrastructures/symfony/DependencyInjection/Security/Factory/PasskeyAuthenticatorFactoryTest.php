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

namespace Teknoo\Tests\East\CommonBundle\DependencyInjection\Security\Factory;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Teknoo\East\CommonBundle\DependencyInjection\Security\Factory\PasskeyAuthenticatorFactory;
use Teknoo\East\CommonBundle\Security\Authenticator\PasskeyAuthenticator;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(PasskeyAuthenticatorFactory::class)]
class PasskeyAuthenticatorFactoryTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function processConfiguration(array $config): array
    {
        $node = new ArrayNodeDefinition('passkey');
        new PasskeyAuthenticatorFactory()->addConfiguration($node);

        return new Processor()->process($node->getNode(), [$config]);
    }

    public function testGetPriority(): void
    {
        $this->assertSame(-35, new PasskeyAuthenticatorFactory()->getPriority());
    }

    public function testGetKey(): void
    {
        $this->assertSame('passkey', new PasskeyAuthenticatorFactory()->getKey());
    }

    public function testAddConfigurationWithDefaultValues(): void
    {
        $config = $this->processConfiguration([]);

        $this->assertSame('/login_check', $config['check_path']);
        $this->assertSame('_passkey_credential', $config['credential_parameter']);
        $this->assertFalse($config['enable_csrf']);
        $this->assertSame('_csrf_token', $config['csrf_parameter']);
        $this->assertSame('authenticate', $config['csrf_token_id']);
    }

    public function testCreateAuthenticator(): void
    {
        $container = new ContainerBuilder();
        $config = $this->processConfiguration([
            'check_path' => 'app_passkey_check',
            'login_path' => 'app_login',
            'default_target_path' => 'app_home',
            'enable_csrf' => true,
        ]);

        $id = new PasskeyAuthenticatorFactory()->createAuthenticator($container, 'main', $config, 'with_passkey');

        $this->assertSame('teknoo.east.common.security.authenticator.passkey.main', $id);

        $definition = $container->getDefinition($id);
        $this->assertInstanceOf(ChildDefinition::class, $definition);
        $this->assertSame(PasskeyAuthenticator::class, $definition->getParent());
        $this->assertEquals(new Reference('with_passkey'), $definition->getArgument(1));
        $this->assertInstanceOf(Reference::class, $definition->getArgument(2));
        $this->assertInstanceOf(Reference::class, $definition->getArgument(3));
        $this->assertSame('app_passkey_check', $definition->getArgument(6));
        $this->assertSame('_passkey_credential', $definition->getArgument(7));
        $this->assertTrue($definition->getArgument(8));
        $this->assertSame('_csrf_token', $definition->getArgument(9));
        $this->assertSame('authenticate', $definition->getArgument(10));
        $this->assertTrue($container->hasDefinition((string) $definition->getArgument(2)));
        $this->assertTrue($container->hasDefinition((string) $definition->getArgument(3)));
    }
}
