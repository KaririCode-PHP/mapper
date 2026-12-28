<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Integration;

use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Mapper\Configuration\MapperConfiguration;
use KaririCode\Mapper\Contract\RuleRegistry;
use KaririCode\Mapper\Core\AttributeMapper;
use KaririCode\Mapper\Core\InMemoryRuleRegistry;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\Mapper\Exception\ConfigurationException;
use KaririCode\Mapper\Exception\UnsupportedInputException;
use KaririCode\Mapper\Integration\MappingProcessor;
use KaririCode\Mapper\Integration\ObjectMappingProcessor;
use KaririCode\Mapper\Provider\MapperServiceProvider;
use KaririCode\Mapper\Tests\Support\Account;
use KaririCode\Mapper\Tests\Support\MemoryContainer;
use KaririCode\Mapper\Tests\Support\ReflectionApplier;
use KaririCode\Mapper\Tests\Support\ReflectionInspector;
use KaririCode\Mapper\Tests\Support\SignUp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

// ── Unit: IntegrationTest ────────────────────────────────────────────
// The processors and the service provider.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(MappingProcessor::class)]
#[CoversClass(ObjectMappingProcessor::class)]
#[CoversClass(MapperServiceProvider::class)]
final class IntegrationTest extends TestCase
{
    #[Test]
    public function theArrayProcessorReturnsTheMappedFields(): void
    {
        $processor = new MappingProcessor(new MapperEngine(), ['age' => ['rules' => ['cast_int']], 'city' => 'address.city']);

        self::assertSame(['age' => 30, 'city' => 'Crato'], $processor->process(['age' => '30', 'address' => ['city' => 'Crato'], 'other' => 1]));
    }

    #[Test]
    public function theObjectProcessorFillsACopyOfItsPrototypePerInput(): void
    {
        $prototype = new Account();
        $processor = new ObjectMappingProcessor(new AttributeMapper(new MapperEngine(), new ReflectionInspector(), new ReflectionApplier()), $prototype);
        $first = $processor->process(new SignUp());
        $second = $processor->process(new SignUp());

        self::assertInstanceOf(Account::class, $first);
        self::assertSame(['Walmir Silva', 30], [$first->fullName, $first->age]);
        self::assertNotSame($first, $second);
        self::assertSame(['', 0], [$prototype->fullName, $prototype->age]);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function notArrays(): iterable
    {
        yield 'a string' => ['{"a":1}', 'string'];
        yield 'an object' => [new stdClass(), 'stdClass'];
        yield 'null' => [null, 'null'];
    }

    #[Test]
    #[DataProvider('notArrays')]
    #[Group('fail-closed')]
    public function theArrayProcessorTakesArraysOnly(mixed $input, string $type): void
    {
        $this->expectException(UnsupportedInputException::class);
        $this->expectExceptionMessage("[MAP_3740] MappingProcessor expects an array of fields, {$type} given.");

        (new MappingProcessor(new MapperEngine(), []))->process($input);
    }

    #[Test]
    #[Group('fail-closed')]
    public function theObjectProcessorTakesObjectsOnly(): void
    {
        $processor = new ObjectMappingProcessor(new AttributeMapper(new MapperEngine(), new ReflectionInspector(), new ReflectionApplier()), new Account());

        $this->expectException(UnsupportedInputException::class);
        $this->expectExceptionMessage('[MAP_3740] ObjectMappingProcessor expects an object, array given.');

        $processor->process(['fullName' => 'x']);
    }

    #[Test]
    public function theProviderBindsTheServicesAsSingletons(): void
    {
        $container = new MemoryContainer();
        $configuration = new MapperConfiguration(trackMappings: false);
        $events = 0;
        $provider = new MapperServiceProvider(configuration: $configuration, observer: static function () use (&$events): void {
            ++$events;
        });
        $provider->register($container);
        $provider->boot();
        $container->instance(PropertyInspector::class, new ReflectionInspector());
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());

        self::assertSame([RuleRegistry::class, MapperEngine::class, AttributeMapper::class], $container->singletons);
        $registry = $container->get(RuleRegistry::class);
        $engine = $container->get(MapperEngine::class);
        $mapper = $container->get(AttributeMapper::class);
        self::assertInstanceOf(InMemoryRuleRegistry::class, $registry);
        self::assertCount(17, $registry->aliases());
        self::assertInstanceOf(MapperEngine::class, $engine);
        self::assertSame($registry, $engine->registry);
        self::assertSame($configuration, $engine->configuration);
        self::assertSame($engine, $container->get(MapperEngine::class));
        self::assertInstanceOf(AttributeMapper::class, $mapper);
        $account = $mapper->map(source: new SignUp(), target: new Account());
        self::assertSame(30, $account->result->get('age'));
        self::assertSame([], $account->result->mappings);
        self::assertSame(2, $events);
    }

    #[Test]
    public function theProviderWorksWithItsDefaults(): void
    {
        $container = new MemoryContainer();
        (new MapperServiceProvider())->register($container);
        $engine = $container->get(MapperEngine::class);

        self::assertInstanceOf(MapperEngine::class, $engine);
        self::assertTrue($engine->configuration->trackMappings);
        self::assertSame(['a' => 1], $engine->map(['a' => '1'], ['a' => ['rules' => ['cast_int']]])->mapped);
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function wrongBindings(): iterable
    {
        yield 'a registry that is not one' => [RuleRegistry::class, new stdClass(), MapperEngine::class];
        yield 'an engine that is not one' => [MapperEngine::class, 'engine', AttributeMapper::class];
        yield 'an inspector that is not one' => [PropertyInspector::class, [], AttributeMapper::class];
        yield 'an applier that is not one' => [PropertyChangeApplier::class, null, AttributeMapper::class];
    }

    #[Test]
    #[DataProvider('wrongBindings')]
    #[Group('fail-closed')]
    public function aWrongBindingIsTheApplicationsMistake(string $id, mixed $service, string $requested): void
    {
        $container = new MemoryContainer();
        (new MapperServiceProvider())->register($container);
        $container->instance(PropertyInspector::class, new ReflectionInspector());
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());
        $container->instance($id, $service);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('[MAP_3720] The container resolves "' . str_replace('\\', '\\\\', $id) . '" to ' . get_debug_type($service) . ', which is not an instance of it.');

        $container->get($requested);
    }
}
