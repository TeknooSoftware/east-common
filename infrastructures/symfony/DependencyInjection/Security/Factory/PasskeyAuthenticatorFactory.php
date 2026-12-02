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

namespace Teknoo\East\CommonBundle\DependencyInjection\Security\Factory;

use Symfony\Bundle\SecurityBundle\DependencyInjection\Security\Factory\AbstractFactory;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Teknoo\East\CommonBundle\Security\Authenticator\PasskeyAuthenticator;

/**
 * Factory of Symfony Security to configure `PasskeyAuthenticator` in a firewall, with the key `passkey`. It accepts
 * the options of `form_login`, the name of the field of the passkey and the CSRF options.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class PasskeyAuthenticatorFactory extends AbstractFactory
{
    private const int PRIORITY = -35;

    public function __construct()
    {
        $this->addOption('credential_parameter', '_passkey_credential');
        $this->addOption('csrf_parameter', '_csrf_token');
        $this->addOption('csrf_token_id', 'authenticate');
        $this->addOption('enable_csrf', false);
    }

    public function getPriority(): int
    {
        return self::PRIORITY;
    }

    public function getKey(): string
    {
        return 'passkey';
    }

    /**
     * @param array<string, mixed> $config
     */
    public function createAuthenticator(
        ContainerBuilder $container,
        string $firewallName,
        array $config,
        string $userProviderId,
    ): string {
        $authenticatorId = 'teknoo.east.common.security.authenticator.passkey.' . $firewallName;

        $container->setDefinition($authenticatorId, new ChildDefinition(PasskeyAuthenticator::class))
            ->replaceArgument(1, new Reference($userProviderId))
            ->replaceArgument(
                2,
                new Reference($this->createAuthenticationSuccessHandler($container, $firewallName, $config)),
            )
            ->replaceArgument(
                3,
                new Reference($this->createAuthenticationFailureHandler($container, $firewallName, $config)),
            )
            ->replaceArgument(6, $config['check_path'])
            ->replaceArgument(7, $config['credential_parameter'])
            ->replaceArgument(8, $config['enable_csrf'])
            ->replaceArgument(9, $config['csrf_parameter'])
            ->replaceArgument(10, $config['csrf_token_id']);

        return $authenticatorId;
    }
}
