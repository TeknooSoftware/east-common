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

namespace Teknoo\East\CommonBundle\Form\DataMapper;

use ReflectionNamedType;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\FormInterface;
use Teknoo\Immutable\ImmutableInterface;
use Teknoo\Recipe\Promise\Promise;
use Throwable;
use Traversable;

use function iterator_to_array;

/**
 * DataMapper for classes implementing ImmutableInterface.
 * Reads properties via public props/getters for mapDataToForms.
 * Creates a new instance via constructor reflection for mapFormsToData.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class ImmutableDataMapper extends AbstractDataMapper
{
    use DataReaderTrait;


    public function mapDataToForms(mixed $viewData, Traversable $forms): void
    {
        $this->doMapDataToForms($viewData, $forms, $this->mappedClass);
    }

    public function mapFormsToData(Traversable $forms, mixed &$viewData): void
    {
        $ref = self::getReflectionClass($this->mappedClass);
        $constructor = $ref->getConstructor();

        if (null === $constructor) {
            $viewData = $ref->newInstance();
            return;
        }

        $forms = iterator_to_array($forms);
        $params = [];

        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();

            $value = null;

            if ($parameter->isDefaultValueAvailable()) {
                $value = $parameter->getDefaultValue();
            }

            if (
                isset($forms[$name])
                && $forms[$name]->isSubmitted()
                && !$forms[$name]->isDisabled()
                && $forms[$name]->isSynchronized()
            ) {
                $value = $forms[$name]->getData();
            }

            // A field not submitted, or submitted with a wrong format, keeps the value of the current object
            if (
                isset($forms[$name])
                && !$forms[$name]->isDisabled()
                && (!$forms[$name]->isSubmitted() || !$forms[$name]->isSynchronized())
                && $viewData instanceof $this->mappedClass
            ) {
                /** @var Promise<mixed, mixed, mixed> $promise */
                $promise = new Promise(
                    static function (mixed $currentValue): mixed {
                        // Prevent issue with persisting operation and conflict
                        if ($currentValue instanceof ImmutableInterface) {
                            return clone $currentValue;
                        }

                        return $currentValue;
                    },
                );

                $this->readField($ref, $viewData, $name, $promise->success(...));
                $value = $promise->fetchResult(static fn (): mixed => $value);
            }

            $parameterType = $parameter->getType();
            if (
                null === $value
                && !$parameter->allowsNull()
                && $parameterType instanceof ReflectionNamedType
                && $parameterType->getName() === 'string'
            ) {
                $value = '';
            }

            // Symfony changes this exception into an error of the form
            if (null === $value && !$parameter->allowsNull()) {
                throw new TransformationFailedException(
                    message: 'The parameter "' . $name . '" of "' . $this->mappedClass . '" needs a value',
                    code: 400,
                );
            }

            $params[] = $value;
        }

        try {
            $viewData = $ref->newInstanceArgs($params);
        } catch (Throwable $e) {
            throw new TransformationFailedException(
                message: $e->getMessage(),
                code: 400,
                previous: $e,
            );
        }
    }

    public function support(string $class): bool
    {
        return is_a($class, ImmutableInterface::class, true);
    }
}
