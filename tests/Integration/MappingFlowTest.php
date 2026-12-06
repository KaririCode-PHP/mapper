<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Integration;

use DateTimeImmutable;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Mapper\Core\AttributeMapper;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\Mapper\Event\MappingCompletedEvent;
use KaririCode\Mapper\Event\MappingStartedEvent;
use KaririCode\Mapper\Integration\MappingProcessor;
use KaririCode\Mapper\Integration\ObjectMappingProcessor;
use KaririCode\Mapper\Provider\MapperServiceProvider;
use KaririCode\Mapper\Tests\Support\Member;
use KaririCode\Mapper\Tests\Support\MemberView;
use KaririCode\Mapper\Tests\Support\MemoryContainer;
use KaririCode\Mapper\Tests\Support\ReflectionApplier;
use KaririCode\Mapper\Tests\Support\ReflectionInspector;
use KaririCode\Mapper\Tests\Support\Status;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Integration: MappingFlowTest ─────────────────────────────────────
// A payload through the processors, an entity and a readonly view.
// ─────────────────────────────────────────────────────────────────────

#[CoversNothing]
final class MappingFlowTest extends TestCase
{
    #[Test]
    public function aPayloadBecomesAnEntityAndTheEntityAView(): void
    {
        $events = [];
        $container = new MemoryContainer();
        (new MapperServiceProvider(observer: static function (object $event) use (&$events): void {
            $events[] = $event::class;
        }))->register($container);
        $container->instance(PropertyInspector::class, new ReflectionInspector());
        $container->instance(PropertyChangeApplier::class, new ReflectionApplier());
        $engine = $container->get(MapperEngine::class);
        $mapper = $container->get(AttributeMapper::class);
        self::assertInstanceOf(MapperEngine::class, $engine);
        self::assertInstanceOf(AttributeMapper::class, $mapper);

        $payload = json_decode('{"first_name":"walmir","last_name":"silva","age":" 41 ","newsletter":"Yes","status":"active","born":"28/02/1985","tags":[{"name":"vip"},null,{"name":"beta"}],"isAdmin":true}', true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        $fields = (new MappingProcessor($engine, [
            'fullName' => ['source' => 'first_name', 'rules' => [['concat', ['fields' => ['last_name'], 'separator' => '_']]]],
            'age' => ['rules' => ['cast_int']],
            'newsletter' => ['rules' => ['cast_bool']],
            'status' => ['rules' => [['enum_convert', ['enum_class' => Status::class]]]],
            'birthDate' => ['source' => 'born', 'rules' => [['datetime_convert', ['format' => 'd/m/Y', 'output' => 'object', 'timezone' => 'America/Fortaleza']]]],
            'tags' => ['rules' => ['filter_collection', ['map_each', ['field' => 'name']]]],
        ]))->process($payload);
        $member = (new ObjectMappingProcessor($mapper, new Member()))->process((object) $fields);

        self::assertInstanceOf(Member::class, $member);
        self::assertSame(['walmir_silva', 41, true, Status::Active, ['vip', 'beta']], [$member->fullName, $member->age, $member->newsletter, $member->status, $member->tags]);
        self::assertInstanceOf(DateTimeImmutable::class, $member->birthDate);
        self::assertSame('1985-02-28T00:00:00-03:00', $member->birthDate->format(DATE_ATOM));

        $view = $mapper->map(source: $member, target: new MemberView())->object;

        self::assertEquals(new MemberView(handle: 'walmirSilva', born: '1985-02-28', status: 'active', tags: ['vip', 'beta'], age: '41'), $view);
        self::assertSame([MappingStartedEvent::class, MappingCompletedEvent::class, MappingStartedEvent::class, MappingCompletedEvent::class, MappingStartedEvent::class, MappingCompletedEvent::class], $events);
    }
}
