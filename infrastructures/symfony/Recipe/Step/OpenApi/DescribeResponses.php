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

namespace Teknoo\East\CommonBundle\Recipe\Step\OpenApi;

use Psr\Container\ContainerInterface;
use ReflectionClass;
use stdClass;
use Symfony\Component\TypeInfo\TypeContext\TypeContextFactory;
use Teknoo\East\Common\Contracts\Recipe\Step\OpenApi\DescribeResponsesInterface;
use Teknoo\East\Common\Recipe\Step\OpenApi\BuildOpenApiDocument;
use Teknoo\East\CommonBundle\Twig\Extension\ApiCollectionSerializing;
use Teknoo\East\CommonBundle\Twig\Extension\ApiObjectSerializing;
use Teknoo\East\CommonBundle\Twig\Extension\ApiObjectWithFormSerializing;
use Teknoo\East\Foundation\Manager\ManagerInterface;
use Teknoo\East\Foundation\Normalizer\Object\SchemaDescriber;
use Teknoo\Recipe\Promise\Promise;
use Throwable;
use Twig\Environment;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Expression\Variable\ContextVariable;
use Twig\Node\Node;
use Twig\Node\Nodes;
use Twig\Node\SetNode;
use Twig\TwigFilter;

use function array_keys;
use function array_shift;
use function class_exists;
use function implode;
use function is_a;
use function is_array;
use function is_object;
use function is_string;
use function ltrim;
use function preg_match;
use function str_replace;
use function str_starts_with;
use function strrchr;
use function substr;

/**
 * Step to describe with a JSON Schema the `data` of the answer of the routes of the API, and to give the short name of
 * the class of the object of each route. It reads, without rendering it, the template of the route: the first filter
 * `east_api_*` of East Common (or of a subclass) whose meta has no `error: true` gives the envelope and the groups. A
 * hash written in the template gives its keys. Else the data are the object of the route: its class is `objectClass`,
 * or the class given by its loader (`@implements LoaderInterface<X>`), described with the `SchemaDescriber` of East
 * Foundation. Groups or values computed in the template, or a loader that cannot be built, leave the answer not
 * described.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 *
 * @phpstan-import-type ApiRoute from BuildOpenApiDocument
 * @phpstan-import-type ApiResponseBody from BuildOpenApiDocument
 * @phpstan-type Answer array{envelope: 'object'|'collection', data: array<string, mixed>|null, groups: string[]|null}
 */
class DescribeResponses implements DescribeResponsesInterface
{
    private const string SCHEMAS = '#/components/schemas/';

    private const string LOADER_TYPE = '/@implements\s+[\w\\\\]*LoaderInterface<\s*([\w\\\\]+)\s*>/';

    public function __construct(
        private readonly Environment $twig,
        private readonly ContainerInterface $container,
        private readonly SchemaDescriber $schemaDescriber,
        private readonly ?TypeContextFactory $typeContextFactory = null,
    ) {
    }

    /**
     * @param ApiRoute[] $openApiRoutes
     */
    public function __invoke(
        ManagerInterface $manager,
        array $openApiRoutes,
    ): DescribeResponsesInterface {
        /** @var array<string, ApiResponseBody> $responseBodies */
        $responseBodies = [];
        /** @var array<string, array<string, mixed>> $schemas */
        $schemas = [];
        /** @var array<string, string> $classesOfSchemas */
        $classesOfSchemas = [];
        /** @var array<string, string> $objectNames */
        $objectNames = [];

        foreach ($openApiRoutes as $route) {
            $className = $this->findClass($route['defaults']);
            if (null !== $className) {
                $objectNames[$route['name']] = substr((string) strrchr('\\' . $className, '\\'), 1);
            }

            $answer = $this->readTemplate($route['defaults']['template'] ?? null);
            if (null === $answer) {
                continue;
            }

            $data = $answer['data'];
            if (null !== $data) {
                $responseBodies[$route['name']] = ['envelope' => $answer['envelope'], 'data' => $data];

                continue;
            }

            $groups = $answer['groups'];
            if (null === $groups || null === $className) {
                continue;
            }

            $groupsName = 'default';
            if (!empty($groups)) {
                $groupsName = implode('.', $groups);
            }

            //Two classes with the same short name: the second is named with its namespace
            $name = $objectNames[$route['name']] . '.' . $groupsName;
            if (isset($classesOfSchemas[$name]) && $className !== $classesOfSchemas[$name]) {
                $name = str_replace('\\', '.', $className) . '.' . $groupsName;
            }

            if (!isset($schemas[$name])) {
                /** @var Promise<array<string, mixed>|stdClass, array<string, mixed>|null, mixed> $promise */
                $promise = new Promise(
                    static function (array|stdClass $schema): ?array {
                        if ($schema instanceof stdClass) {
                            //Not an object of the normalizer of East Foundation: its data are unknown
                            return null;
                        }

                        return $schema;
                    },
                );

                $this->schemaDescriber->describe($className, $groups, $promise);

                $schema = $promise->fetchResult();
                if (!is_array($schema)) {
                    continue;
                }

                $schemas[$name] = $schema;
                $classesOfSchemas[$name] = $className;
            }

            $responseBodies[$route['name']] = [
                'envelope' => $answer['envelope'],
                'data' => ['$ref' => self::SCHEMAS . $name],
            ];
        }

        $manager->updateWorkPlan([
            'openApiResponseBodies' => $responseBodies,
            'openApiSchemas' => $schemas,
            'openApiObjectNames' => $objectNames,
        ]);

        return $this;
    }

    /**
     * @return Answer|null
     */
    private function readTemplate(mixed $template): ?array
    {
        if (!is_string($template)) {
            return null;
        }

        //Like the router of East Foundation, `@@` is an escaped `@`
        if (str_starts_with($template, '@@')) {
            $template = substr($template, 1);
        }

        try {
            $module = $this->twig->parse(
                $this->twig->tokenize(
                    $this->twig->getLoader()->getSourceContext($template),
                ),
            );
        } catch (Throwable) {
            //Not a template of Twig: the answer stays not described
            return null;
        }

        /** @var array<string, array<string, mixed>|null> $literals */
        $literals = [];
        $nodes = [$module];
        while (!empty($nodes)) {
            $node = array_shift($nodes);

            //A hash written in the template and kept in a variable, like `{% set object = {"id": id} %}`
            if ($node instanceof SetNode && false === $node->getAttribute('capture')) {
                $values = $node->getNode('values');
                foreach ($node->getNode('names') as $index => $assigned) {
                    //Twig keeps the text of a captured block as a constant
                    $value = $values;
                    if ($values instanceof Nodes) {
                        $value = $values->getNode((string) $index);
                    }

                    $name = $assigned->getAttribute('name');
                    if (is_string($name)) {
                        $literals[$name] = $this->describeLiteral($value);
                    }
                }
            }

            if ($node instanceof FilterExpression) {
                $answer = $this->readFilter($node, $literals);
                if (null !== $answer) {
                    return $answer;
                }
            }

            $children = [];
            foreach ($node as $child) {
                $children[] = $child;
            }

            $nodes = [...$children, ...$nodes];
        }

        return null;
    }

    /**
     * @param array<string, array<string, mixed>|null> $literals
     * @return Answer|null
     */
    private function readFilter(FilterExpression $node, array $literals): ?array
    {
        /** @var TwigFilter $twigFilter */
        $twigFilter = $node->getAttribute('twig_callable');
        $callable = $twigFilter->getCallable();
        if (!is_array($callable)) {
            return null;
        }

        //The position of the argument `context` of the filter
        $filter = match (true) {
            is_a($callable[0], ApiCollectionSerializing::class, true) => ['collection', 2],
            is_a($callable[0], ApiObjectWithFormSerializing::class, true) => ['object', 1],
            is_a($callable[0], ApiObjectSerializing::class, true) => ['object', 0],
            default => null,
        };

        if (null === $filter) {
            return null;
        }

        [$envelope, $contextPosition] = $filter;
        $arguments = $node->getNode('arguments');

        //The document describes already the answers of errors
        $meta = $this->argument($arguments, 'meta', $contextPosition + 2);
        if ($meta instanceof ArrayExpression) {
            foreach ($this->pairs($meta) as [$key, $value]) {
                if (
                    $key instanceof ConstantExpression
                    && 'error' === $key->getAttribute('value')
                    && $value instanceof ConstantExpression
                    && true === $value->getAttribute('value')
                ) {
                    return null;
                }
            }
        }

        //Without context, the normalizer uses the group `default`
        $groups = [];
        $context = $this->argument($arguments, 'context', $contextPosition);
        if (null !== $context) {
            $groups = $this->readGroups($context);
        }

        $value = $node->getNode('node');
        $name = null;
        if ($value instanceof ContextVariable) {
            $name = $value->getAttribute('name');
        }

        if (is_string($name)) {
            return [
                'envelope' => $envelope,
                'data' => $literals[$name] ?? null,
                'groups' => $groups,
            ];
        }

        //A hash written in the filter gives its keys, another value computed in the template gives no schema
        return [
            'envelope' => $envelope,
            'data' => $this->describeLiteral($value),
            'groups' => null,
        ];
    }

    private function argument(Node $arguments, string $name, int $position): ?Node
    {
        if ($arguments->hasNode($name)) {
            return $arguments->getNode($name);
        }

        if ($arguments->hasNode((string) $position)) {
            return $arguments->getNode((string) $position);
        }

        return null;
    }

    /**
     * @return string[]|null
     */
    private function readGroups(Node $context): ?array
    {
        //A context computed in the template: its groups are unknown
        if (!$context instanceof ArrayExpression) {
            return null;
        }

        $groups = [];
        foreach ($this->pairs($context) as [$key, $value]) {
            if (!$key instanceof ConstantExpression || 'groups' !== $key->getAttribute('value')) {
                continue;
            }

            if (!$value instanceof ArrayExpression) {
                return null;
            }

            foreach ($this->pairs($value) as [, $group]) {
                if (!$group instanceof ConstantExpression || !is_string($group->getAttribute('value'))) {
                    return null;
                }

                $groups[] = $group->getAttribute('value');
            }
        }

        return $groups;
    }

    /**
     * The children of a hash or of a list of Twig are its keys and its values, one after the other.
     *
     * @return iterable<array{Node, Node}>
     */
    private function pairs(ArrayExpression $array): iterable
    {
        $key = null;
        foreach ($array as $child) {
            if (null === $key) {
                $key = $child;

                continue;
            }

            yield [$key, $child];

            $key = null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function describeLiteral(Node $node): ?array
    {
        if (!$node instanceof ArrayExpression) {
            return null;
        }

        $properties = [];
        foreach ($this->pairs($node) as [$key]) {
            $name = null;
            if ($key instanceof ConstantExpression) {
                $name = $key->getAttribute('value');
            }

            //A list or computed keys: its data are unknown
            if (!is_string($name)) {
                return null;
            }

            $properties[$name] = new stdClass();
        }

        if (empty($properties)) {
            return null;
        }

        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
        ];
    }

    /**
     * @param array<string, mixed> $defaults
     * @return class-string|null
     */
    private function findClass(array $defaults): ?string
    {
        $objectClass = $defaults['objectClass'] ?? null;
        if (is_string($objectClass) && class_exists($objectClass)) {
            return $objectClass;
        }

        //Like the router of East Foundation, a service is given with `@`, and `@@` is an escaped `@`
        $loader = $defaults['loader'] ?? null;
        if (!is_string($loader) || !str_starts_with($loader, '@') || str_starts_with($loader, '@@')) {
            return null;
        }

        $serviceId = substr($loader, 1);
        if (!$this->container->has($serviceId)) {
            return null;
        }

        try {
            $service = $this->container->get($serviceId);
        } catch (Throwable) {
            //A loader that cannot be built: the class of its objects stays unknown, the document is still built
            return null;
        }

        if (!is_object($service)) {
            return null;
        }

        //The class of the objects of the loader, in its PHPDoc or in the PHPDoc of a parent class
        $type = null;
        $declaringClass = $service::class;
        $reflection = new ReflectionClass($service);
        while (null === $type && false !== $reflection) {
            if (1 === preg_match(self::LOADER_TYPE, (string) $reflection->getDocComment(), $matches)) {
                $type = $matches[1];
                $declaringClass = $reflection->getName();
            }

            $reflection = $reflection->getParentClass();
        }

        if (null === $type) {
            return null;
        }

        $className = ltrim($type, '\\');
        if (!str_starts_with($type, '\\')) {
            //A short name: the `use` of the file of the class give its namespace
            if (null === $this->typeContextFactory) {
                return null;
            }

            $className = $this->typeContextFactory->createFromClassName($declaringClass)->normalize($type);
        }

        if (!class_exists($className)) {
            return null;
        }

        return $className;
    }
}
