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

namespace Teknoo\Tests\East\CommonBundle\DependencyInjection;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\TypeInfo\TypeContext\TypeContextFactory;
use Teknoo\East\CommonBundle\DependencyInjection\TeknooEastCommonExtension;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(TeknooEastCommonExtension::class)]
class TeknooEastCommonExtensionTest extends TestCase
{
    private (ContainerBuilder&Stub)|(ContainerBuilder&MockObject)|null $container = null;

    private function getContainerBuilderMock(bool $stub = false): (ContainerBuilder&Stub)|(ContainerBuilder&MockObject)
    {
        if (!$this->container instanceof ContainerBuilder) {
            if ($stub) {
                $this->container = $this->createStub(ContainerBuilder::class);
            } else {
                $this->container = $this->createMock(ContainerBuilder::class);
            }
        }

        return $this->container;
    }

    private function buildExtension(): TeknooEastCommonExtension
    {
        return new TeknooEastCommonExtension();
    }

    private function getExtensionClass(): string
    {
        return TeknooEastCommonExtension::class;
    }

    public function testLoad(): void
    {
        $this->buildExtension()->load([], $this->getContainerBuilderMock(true));
        $this->assertTrue(true);
    }

    public function testLoadRegistersTheFactoryOfTypeInfo(): void
    {
        $container = new ContainerBuilder();
        $this->buildExtension()->load([], $container);

        $this->assertTrue($container->hasDefinition('teknoo.east.common.openapi.type_context_factory'));
        $this->assertSame(
            TypeContextFactory::class,
            $container->getDefinition('teknoo.east.common.openapi.type_context_factory')->getClass(),
        );
    }

    public function testLoadErrorContainer(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildExtension()->load([], new \stdClass());
    }

    public function testLoadErrorConfig(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildExtension()->load(new \stdClass(), $this->container);
    }
}
