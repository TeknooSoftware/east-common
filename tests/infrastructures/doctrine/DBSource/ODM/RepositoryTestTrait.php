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

namespace Teknoo\Tests\East\Common\Doctrine\DBSource\ODM;

use Doctrine\ODM\MongoDB\Query\Builder;
use Doctrine\ODM\MongoDB\Query\Query;
use Doctrine\ODM\MongoDB\Repository\DocumentRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use Teknoo\East\Common\Contracts\DBSource\RepositoryInterface;
use Teknoo\East\Common\Contracts\Object\IdentifiedObjectInterface;
use Teknoo\East\Common\Query\Enum\Direction;
use Teknoo\East\Common\Query\Expr\Greater;
use Teknoo\East\Common\Query\Expr\In;
use Teknoo\East\Common\Query\Expr\Lower;
use Teknoo\East\Common\Query\Expr\NotIn;
use Teknoo\East\Common\Query\Expr\InclusiveOr;
use Teknoo\East\Common\Query\Expr\NotEqual;
use Teknoo\East\Common\Query\Expr\ObjectReference;
use Teknoo\East\Common\Query\Expr\Regex;
use Teknoo\East\Common\Query\Expr\StrictlyGreater;
use Teknoo\East\Common\Query\Expr\StrictlyLower;
use Teknoo\Recipe\Promise\PromiseInterface;

/**
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
trait RepositoryTestTrait
{
    private (DocumentRepository&Stub)|(DocumentRepository&MockObject)|null $objectRepository = null;

    protected function getDoctrineObjectRepositoryMock(bool $stub = false): (DocumentRepository&Stub)|(DocumentRepository&MockObject)
    {
        if (!$this->objectRepository instanceof DocumentRepository) {
            if ($stub) {
                $this->objectRepository = $this->createStub(DocumentRepository::class);
            } else {
                $this->objectRepository = $this->createMock(DocumentRepository::class);
            }
        }

        return $this->objectRepository;
    }

    abstract public function buildRepository(): RepositoryInterface;

    public function testFindBadId(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->find(new \stdClass(), $this->createStub(PromiseInterface::class));
    }

    public function testFindBadPromise(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->find('abc', new \stdClass());
    }

    public function testFindNothing(): void
    {
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->never())->method('success');
        $promise->expects($this->once())->method('fail')->with($this->callback(fn ($value): bool => $value instanceof \DomainException));

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willReturn(null);

        $queryBuilderMock = $this->createMock(Builder::class);

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with(['_id' => 'abc'])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->find('abc', $promise)
        );
    }

    public function testFindOneThing(): void
    {
        $object = new \stdClass();
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with(['_id' => 'abc'])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->find('abc', $promise)
        );
    }

    public function testFindOneThingWithPrime(): void
    {
        $object = new \stdClass();
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with(['_id' => 'abc'])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('field')
            ->with('foo')
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('prime')
            ->with(true)
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->find('abc', $promise, ['foo'])
        );
    }

    public function testFindAllBadPromise(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->findAll(new \stdClass());
    }

    public function testFindAll(): void
    {
        $object = [new \stdClass()];
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findAll($promise)
        );
    }

    public function testFindAllWithPrime(): void
    {
        $object = [new \stdClass()];
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('field')
            ->with('foo')
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('prime')
            ->with(true)
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findAll($promise, ['foo'])
        );
    }

    public function testFindByBadCriteria(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->findBy(new \stdClass(), $this->createStub(PromiseInterface::class));
    }

    public function testFindByBadPromise(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->findBy(['foo' => 'bar'], new \stdClass());
    }

    public function testFindBy(): void
    {
        $this->objectRepository = $this->createMock(DocumentRepository::class);

        $object = [new \stdClass()];
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $this->objectRepository
            ->expects($this->never())
            ->method('findBy');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->objectRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()
                ->findBy(['foo' => 'bar', 'bar' => new In(['foo'])], $promise, ['foo' => Direction::Asc], 1, 2)
        );
    }

    public function testFindByWithPrime(): void
    {
        $this->objectRepository = $this->createMock(DocumentRepository::class);

        $object = [new \stdClass()];
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $this->objectRepository
            ->expects($this->never())
            ->method('findBy');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('field')
            ->with('foo')
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('prime')
            ->with(true)
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->objectRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findBy(
                ['foo' => 'bar', 'bar' => new In(['foo'])],
                $promise,
                ['foo' => Direction::Asc],
                1,
                2,
                ['foo'],
            )
        );
    }

    public function testFindByBadOrder(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->findBy(
            ['foo' => 'bar'],
            $this->createStub(PromiseInterface::class),
            new \stdClass()
        );
    }

    public function testCount(): void
    {
        $this->objectRepository = $this->createMock(DocumentRepository::class);

        $count = 123;
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($count);
        $promise->expects($this->never())->method('fail');

        $this->objectRepository
            ->expects($this->never())
            ->method('findBy');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute')->willReturn($count);

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->objectRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->count(['foo' => 'bar', 'bar' => new In(['foo'])], $promise)
        );
    }

    public function testDistinctBy(): void
    {
        $this->objectRepository = $this->createMock(DocumentRepository::class);

        $values = ['foo', 'bar'];
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($values);
        $promise->expects($this->never())->method('fail');

        $this->objectRepository
            ->expects($this->never())
            ->method('findBy');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('execute')->willReturn($values);

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->objectRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->distinctBy('foo', ['foo' => 'bar', 'bar' => new In(['foo'])], $promise, 1, 2)
        );
    }

    public function testFindOneByBadCriteria(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->findOneBy(new \stdClass(), $this->createStub(PromiseInterface::class));
    }

    public function testFindOneByBadPromise(): void
    {
        $this->expectException(\TypeError::class);
        $this->buildRepository()->findOneBy(['foo' => 'bar'], new \stdClass());
    }

    public function testFindOneByNothing(): void
    {
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->never())->method('success');
        $promise->expects($this->once())
            ->method('fail')
            ->with($this->callback(
                fn ($value): bool => $value instanceof \DomainException && 404 === $value->getCode()
            ));

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willReturn(null);

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with(['foo' => 'bar'])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findOneBy(['foo' => 'bar'], $promise)
        );
    }

    public function testFindOneByExpcetion(): void
    {
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->never())->method('success');
        $promise->expects($this->once())->method('fail')->with($this->callback(fn ($value): bool => $value instanceof \RuntimeException));

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willThrowException(new \RuntimeException());

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with(['foo' => 'bar'])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findOneBy(['foo' => 'bar'], $promise)
        );
    }

    public function testFindOneByOneThing(): void
    {
        $object = new \stdClass();
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);
        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with([
                'foo' => 'bar',
                'bar' => ['$in' => ['foo']],
                'bar2' => ['$nin' => ['foo']],
                'barNot' => ['$ne' => ['foo']],
                'barGte' => ['$gte' => 123],
                'barLte' => ['$lte' => 456],
                'barGt' => ['$gt' => 789],
                'barLt' => ['$lt' => 654],
                'barRegex' => new \MongoDB\BSON\Regex('foo', 'i'),
                '$or' => [
                    ['foo' => 'bar'],
                    ['bar' => 'foo']
                ],
                'hello.$id' => '',
            ])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findOneBy(
                [
                    'foo' => 'bar',
                    'bar' => new In(['foo']),
                    'bar2' => new NotIn(['foo']),
                    'barNot' => new NotEqual(['foo']),
                    'barGte' => new Greater(123),
                    'barLte' => new Lower(456),
                    'barGt' => new StrictlyGreater(789),
                    'barLt' => new StrictlyLower(654),
                    'barRegex' => new Regex('foo', 'i'),
                    new InclusiveOr(
                        ['foo' => 'bar'],
                        ['bar' => 'foo']
                    ),
                    'hello' => new ObjectReference($this->createStub(IdentifiedObjectInterface::class))
                ],
                $promise
            )
        );
    }

    public function testFindOneByOneThingWithPrime(): void
    {
        $object = new \stdClass();
        $promise = $this->createMock(PromiseInterface::class);
        $promise->expects($this->once())->method('success')->with($object);
        $promise->expects($this->never())->method('fail');

        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('getSingleResult')->willReturn($object);

        $queryBuilderMock = $this->createMock(Builder::class);

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('field')
            ->with('foo')
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('prime')
            ->with(true)
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('equals')
            ->with([
                'foo' => 'bar',
                'bar' => ['$in' => ['foo']],
                'bar2' => ['$nin' => ['foo']],
                'barNot' => ['$ne' => ['foo']],
                'barGte' => ['$gte' => 123],
                'barLte' => ['$lte' => 456],
                'barGt' => ['$gt' => 789],
                'barLt' => ['$lt' => 654],
                '$or' => [
                    ['foo' => 'bar'],
                    ['bar' => 'foo']
                ],
                'hello.$id' => '',
            ])
            ->willReturnSelf();

        $queryBuilderMock->expects($this->atLeastOnce())
            ->method('getQuery')
            ->willReturn($query);

        $this->getDoctrineObjectRepositoryMock()
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->willReturn($queryBuilderMock);

        $this->assertInstanceOf(
            RepositoryInterface::class,
            $this->buildRepository()->findOneBy(
                [
                    'foo' => 'bar',
                    'bar' => new In(['foo']),
                    'bar2' => new NotIn(['foo']),
                    'barNot' => new NotEqual(['foo']),
                    'barGte' => new Greater(123),
                    'barLte' => new Lower(456),
                    'barGt' => new StrictlyGreater(789),
                    'barLt' => new StrictlyLower(654),
                    new InclusiveOr(
                        ['foo' => 'bar'],
                        ['bar' => 'foo']
                    ),
                    'hello' => new ObjectReference($this->createStub(IdentifiedObjectInterface::class))
                ],
                $promise,
                ['foo']
            )
        );
    }
}
