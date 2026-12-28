<?php

declare(strict_types=1);

namespace KaririCode\Mapper\Tests\Unit\Core;

use InvalidArgumentException;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Mapper\Attribute\Map;
use KaririCode\Mapper\Configuration\MapperConfiguration;
use KaririCode\Mapper\Core\AttributeMapper;
use KaririCode\Mapper\Core\MapDeclarations;
use KaririCode\Mapper\Core\MapperEngine;
use KaririCode\Mapper\Core\MappingPlan;
use KaririCode\Mapper\Core\PropertyType;
use KaririCode\Mapper\Core\PublicProperty;
use KaririCode\Mapper\Core\SourcePath;
use KaririCode\Mapper\Exception\InvalidAttributeException;
use KaririCode\Mapper\Exception\MapperCode;
use KaririCode\Mapper\Exception\PropertyMismatchException;
use KaririCode\Mapper\Core\Result\MappedObject;
use KaririCode\Mapper\Tests\Support\Account;
use KaririCode\Mapper\Tests\Support\ApiPayload;
use KaririCode\Mapper\Tests\Support\Customer;
use KaririCode\Mapper\Tests\Support\CustomerView;
use KaririCode\Mapper\Tests\Support\Draft;
use KaririCode\Mapper\Tests\Support\FailedInspection;
use KaririCode\Mapper\Tests\Support\InternalRecord;
use KaririCode\Mapper\Tests\Support\Profile;
use KaririCode\Mapper\Tests\Support\ReflectionApplier;
use KaririCode\Mapper\Tests\Support\ReflectionInspector;
use KaririCode\Mapper\Tests\Support\RejectedChange;
use KaririCode\Mapper\Tests\Support\SignUp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use stdClass;

// ── Unit: AttributeMapperTest ────────────────────────────────────────
// Declarations on either side, convention, copies and refusals.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(AttributeMapper::class)]
#[CoversClass(MapDeclarations::class)]
#[CoversClass(MappingPlan::class)]
#[CoversClass(MappedObject::class)]
#[CoversClass(Map::class)]
#[CoversClass(PublicProperty::class)]
#[CoversClass(PropertyType::class)]
#[CoversClass(SourcePath::class)]
final class AttributeMapperTest extends TestCase
{
    private ReflectionInspector $inspector;

    private ReflectionApplier $applier;

    private AttributeMapper $mapper;

    #[\Override]
    protected function setUp(): void
    {
        $this->inspector = new ReflectionInspector();
        $this->applier = new ReflectionApplier();
        $this->mapper = new AttributeMapper(new MapperEngine(), $this->inspector, $this->applier);
    }

    #[Test]
    public function sourceDeclarationsAndConventionFillACopyOfTheTarget(): void
    {
        $target = new Customer();
        $mapped = $this->mapper->map(source: new SignUp(), target: $target);
        $customer = $mapped->object;

        self::assertInstanceOf(Customer::class, $customer);
        self::assertNotSame($target, $customer);
        self::assertSame(['Walmir Silva', 'Walmir Silva', 'walmir@kariricode.org', 30, 'admin', 'KC-2026'], [$customer->fullName, $customer->displayName, $customer->userEmail, $customer->age, $customer->role, $customer->referral]);
        self::assertSame('none', $customer->nickname, 'a null source leaves the target as it was');
        self::assertSame('', $customer->password, 'a private property without a declaration is never read');
        self::assertSame('', $customer->csrfToken, 'an ignored property is never read');
        self::assertSame('', $target->fullName, 'the target passed in stays as it was');
        self::assertSame(['fullName', 'displayName', 'userEmail', 'age', 'referral', 'role'], $mapped->result->mappedFields());
        self::assertSame(['name', 'email', 'age', 'code', 'role', 'nickname'], array_keys($mapped->result->source));
        self::assertSame('type.cast_int', $mapped->result->mappingsFor('age')[0]->ruleName);
        self::assertSame([Map::class], $this->inspector->inspected);
        self::assertCount(1, $this->applier->applied);
    }

    #[Test]
    public function aSourceMayDeclareTargetsATargetDoesNotHave(): void
    {
        $account = $this->mapper->map(source: new SignUp(), target: new Account())->object;

        self::assertInstanceOf(Account::class, $account);
        self::assertSame(['Walmir Silva', 30], [$account->fullName, $account->age]);
    }

    #[Test]
    public function targetDeclarationsReceiveFromSourcePathsAndOpenPrivateProperties(): void
    {
        $mapped = $this->mapper->map(source: new ApiPayload(), target: new InternalRecord());
        $record = $mapped->object;

        self::assertInstanceOf(InternalRecord::class, $record);
        self::assertSame(['Walmir', 'Silva', 'Crato', 'Juazeiro do Norte', 'fallback', 'BR'], [$record->givenName, $record->familyName(), $record->city, $record->billingCity, $record->region, $record->country]);
        self::assertSame(['givenName', 'familyName', 'city', 'billingCity', 'region', 'country'], $mapped->result->mappedFields());
    }

    #[Test]
    public function aReadonlyTargetOpensItsDeclaredPropertiesOnly(): void
    {
        $target = new CustomerView();
        $view = $this->mapper->map(source: new SignUp(), target: $target)->object;

        self::assertInstanceOf(CustomerView::class, $view);
        self::assertSame(['Walmir Silva', 30, 'guest'], [$view->fullName, $view->years, $view->role]);
        self::assertSame(['', 0], [$target->fullName, $target->years]);
    }

    #[Test]
    public function aTargetWithUninitializedPropertiesIsFilledWhereTheSourceHasValues(): void
    {
        $filled = $this->mapper->map(source: new class {
            public string $name = 'Draft 1';

            public int $count = 3;
        }, target: new Draft())->object;
        $partial = $this->mapper->map(source: new class {
            public string $name = 'Draft 2';
        }, target: new Draft())->object;

        self::assertInstanceOf(Draft::class, $filled);
        self::assertSame(['Draft 1', 3], [$filled->title, $filled->count]);
        self::assertInstanceOf(Draft::class, $partial);
        self::assertSame('Draft 2', $partial->title);
        self::assertFalse((new ReflectionProperty(Draft::class, 'count'))->isInitialized($partial));
    }

    #[Test]
    public function anIgnoredTargetPropertyIsNeverWrittenNorRefused(): void
    {
        $target = new class {
            public string $fullName = '';

            #[Map(ignore: true)]
            public string $role = 'kept';

            #[Map(ignore: true)]
            private string $displayName = 'kept';

            public function displayName(): string
            {
                return $this->displayName;
            }
        };
        $copy = $this->mapper->map(source: new SignUp(), target: $target)->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame(['Walmir Silva', 'kept', 'kept'], [$copy->fullName, $copy->role, $copy->displayName()]);
    }

    #[Test]
    public function anIgnoreAppliesOnTheSideItsDeclarationNames(): void
    {
        $source = new class {
            #[Map(target: 'unused', ignore: true)]
            public string $role = 'hidden';

            #[Map(source: 'unused', ignore: true)]
            public string $fullName = 'Walmir';
        };
        $target = new class {
            #[Map(source: 'unused', ignore: true)]
            private string $userEmail = 'kept';

            #[Map(target: 'unused', ignore: true)]
            public string $fullName = '';

            public string $role = 'member';

            public function userEmail(): string
            {
                return $this->userEmail;
            }
        };
        $copy = $this->mapper->map(source: $source, target: $target)->object;
        $fromSignUp = $this->mapper->map(source: new SignUp(), target: $target)->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame(['Walmir', 'member'], [$copy->fullName, $copy->role], 'an outgoing ignore hides a source property, an incoming one does not');
        self::assertInstanceOf($target::class, $fromSignUp);
        self::assertSame(['Walmir Silva', 'kept'], [$fromSignUp->fullName, $fromSignUp->userEmail()], 'an incoming ignore closes a target property quietly, an outgoing one does not');
    }

    #[Test]
    public function aTargetReadsOnlyTheDeclarationsThatApplyToIt(): void
    {
        $target = new class {
            public static string $kind = 'target';

            #[Map(target: 'elsewhere')]
            #[Map(source: 'email')]
            private string $contact = '';

            public function contact(): string
            {
                return $this->contact;
            }
        };
        $copy = $this->mapper->map(source: new SignUp(), target: $target)->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame('walmir@kariricode.org', $copy->contact());
    }

    #[Test]
    public function aGetHookRunsOncePerMapping(): void
    {
        $source = new class {
            public int $reads = 0;

            #[Map(target: 'fullName')]
            public string $name {
                get {
                    ++$this->reads;

                    return 'Walmir';
                }
            }

            public string $role {
                get {
                    ++$this->reads;

                    return 'admin';
                }
            }
        };
        $customer = $this->mapper->map(source: $source, target: new Customer())->object;

        self::assertInstanceOf(Customer::class, $customer);
        self::assertSame(['Walmir', 'admin'], [$customer->fullName, $customer->role]);
        self::assertSame(2, $source->reads);
    }

    #[Test]
    public function declarationsApplyOnTheSideTheyNameAndBothSidesWhenTheyNameNone(): void
    {
        $source = new class {
            #[Map(source: 'elsewhere')]
            public string $title = 'Title';

            #[Map(rules: [['prefix', ['prefix' => 'kc_']]])]
            public string $code = '1';

            public string $secret = 'not written';
        };
        $target = new class {
            public string $title = '';

            public string $code = '';

            #[Map(target: 'nowhere')]
            private string $secret = 'kept';

            public function secret(): string
            {
                return $this->secret;
            }
        };
        $copy = $this->mapper->map(source: $source, target: $target)->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame(['Title', 'kc_1', 'kept'], [$copy->title, $copy->code, $copy->secret()]);
    }

    #[Test]
    public function aDeclarationThatNamesNeitherSideAppliesWhereItsClassIsTheTarget(): void
    {
        $target = new class {
            #[Map(rules: ['cast_int'])]
            private int $age = 0;

            public function age(): int
            {
                return $this->age;
            }
        };
        $copy = $this->mapper->map(source: new class {
            public string $age = '41';
        }, target: $target)->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame(41, $copy->age());
    }

    #[Test]
    public function publicStateIsReadThroughItsHooksAndNothingElseIsRead(): void
    {
        $target = new class {
            public string $first = '';

            public string $display = '';

            public string $pending = 'kept';

            public string $note = 'kept';

            public string $token = 'kept';
        };
        $mapped = $this->mapper->map(source: new Profile(), target: $target);
        $copy = $mapped->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame(['Walmir', 'WALMIR', 'kept', 'kept', 'kept'], [$copy->first, $copy->display, $copy->pending, $copy->note, $copy->token]);
        self::assertSame(['first', 'display', 'address'], array_keys($mapped->result->source));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aSourceDeclarationNamingAClosedPropertyIsRefused(): void
    {
        $target = new class {
            public int $age = 0;

            private string $fullName = '';

            public function fullName(): string
            {
                return $this->fullName;
            }
        };

        try {
            $this->mapper->map(source: new SignUp(), target: $target);
            self::fail('The closed property was written.');
        } catch (InvalidAttributeException $exception) {
            self::assertSame(MapperCode::UnwritableTarget, $exception->errorCode);
            self::assertSame('[MAP_3733] ' . self::quoted(SignUp::class . '::$name') . ' maps to ' . self::quoted($target::class . '::$fullName') . ', which is not publicly settable and declares no #[Map] to receive it.', $exception->getMessage());
        }

        self::assertSame([], $this->applier->applied);
    }

    #[Test]
    #[Group('fail-closed')]
    public function readonlyAndStaticPropertiesAreClosedToSourceDeclarations(): void
    {
        foreach ([new CustomerView(), new class {
            public static string $userEmail = '';
        }] as $target) {
            $source = new class {
                #[Map(target: 'role')]
                #[Map(target: 'userEmail')]
                public string $value = 'x';
            };

            try {
                $this->mapper->map(source: $source, target: $target);
                self::fail('A closed property was named.');
            } catch (InvalidAttributeException $exception) {
                self::assertSame(MapperCode::UnwritableTarget, $exception->errorCode);
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function twoDeclarationsForOneTargetPropertyAreRefused(): void
    {
        $twoSources = new class {
            #[Map(target: 'fullName')]
            public string $first = 'a';

            #[Map(target: 'fullName')]
            public string $nick = 'b';
        };
        $twoIncoming = new class {
            #[Map(source: 'a')]
            #[Map(source: 'b')]
            public string $fullName = '';
        };

        foreach ([[$twoSources, new Customer(), Customer::class], [new SignUp(), $twoIncoming, $twoIncoming::class]] as [$source, $target, $class]) {
            try {
                $this->mapper->map(source: $source, target: $target);
                self::fail('The duplicate was accepted.');
            } catch (InvalidAttributeException $exception) {
                self::assertSame(MapperCode::DuplicateTarget, $exception->errorCode);
                self::assertSame('[MAP_3734] More than one #[Map] declaration fills ' . self::quoted($class . '::$fullName') . '.', $exception->getMessage());
            }
        }
    }

    #[Test]
    public function aSourceDeclarationTakesPrecedenceOverTheTargetsOwn(): void
    {
        $target = new class {
            #[Map(source: 'email', rules: [['prefix', ['prefix' => 'target:']]])]
            public string $fullName = '';
        };
        $copy = $this->mapper->map(source: new SignUp(), target: $target)->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame('Walmir Silva', $copy->fullName);
    }

    #[Test]
    #[Group('fail-closed')]
    public function contradictoryOrEmptyArgumentsAreRefusedWithTheProperty(): void
    {
        $both = new class {
            #[Map(source: 'a', target: 'b')]
            public string $x = '';
        };
        $emptySource = new class {
            #[Map(source: '')]
            public string $x = '';
        };
        $emptyTarget = new class {
            #[Map(target: '')]
            public string $x = '';
        };
        $cases = [
            [$both, new Customer(), $both::class, 'it sets both source and target; set target on a source property, source on a target property'],
            [new SignUp(), $emptySource, $emptySource::class, 'its source path is empty'],
            [$emptyTarget, new Customer(), $emptyTarget::class, 'its target property is empty'],
        ];

        foreach ($cases as [$source, $target, $class, $reason]) {
            try {
                $this->mapper->map(source: $source, target: $target);
                self::fail('The declaration was accepted.');
            } catch (InvalidAttributeException $exception) {
                self::assertSame(MapperCode::InvalidAttribute, $exception->errorCode);
                self::assertSame('[MAP_3731] The #[Map] of ' . self::quoted($class . '::$x') . ' is invalid: ' . $reason . '.', $exception->getMessage());
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function twoClassesWithNothingInCommonAreRefused(): void
    {
        $this->expectException(InvalidAttributeException::class);
        $this->expectExceptionMessage('[MAP_3732] Nothing maps from "stdClass" to ' . self::quoted(Customer::class) . ': no #[Map] declaration applies and no public property shares a name.');

        $this->mapper->map(source: new stdClass(), target: new Customer());
    }

    #[Test]
    public function aStdClassSourceMapsByConvention(): void
    {
        $source = new stdClass();
        $source->fullName = 'Walmir';
        $source->age = 41;
        $customer = $this->mapper->map(source: $source, target: new Customer())->object;

        self::assertInstanceOf(Customer::class, $customer);
        self::assertSame(['Walmir', 41], [$customer->fullName, $customer->age]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aValueThatDoesNotFitIsRefusedBeforeAnyCopy(): void
    {
        try {
            $this->mapper->map(source: new class {
                public string $fullName = 'ok';

                public string $age = 'thirty';
            }, target: new Customer());
            self::fail('The value was written.');
        } catch (PropertyMismatchException $exception) {
            self::assertSame(MapperCode::PropertyMismatch, $exception->errorCode);
            self::assertSame('[MAP_3730] The mapped value of ' . self::quoted(Customer::class . '::$age') . ' does not fit it (string given).', $exception->getMessage());
        }

        self::assertSame([], $this->applier->applied);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aCopyTheApplierRefusesIsAMismatch(): void
    {
        $rejected = new RejectedChange('refused');
        $mapper = new AttributeMapper(new MapperEngine(), $this->inspector, new class ($rejected) implements PropertyChangeApplier {
            public function __construct(
                private RejectedChange $rejected,
            ) {}

            public function applyChanges(object $object, array $changes): object
            {
                throw $this->rejected;
            }
        });

        try {
            $mapper->map(source: new SignUp(), target: new Account());
            self::fail('The refusal was lost.');
        } catch (PropertyMismatchException $exception) {
            self::assertSame('[MAP_3730] A copy of ' . self::quoted(Account::class) . ' refused the mapped values; the previous exception names the property.', $exception->getMessage());
            self::assertSame($rejected, $exception->getPrevious());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function anExceptionFromASetHookReachesTheCaller(): void
    {
        $target = new class {
            public string $userEmail = '' {
                set(string $value) {
                    $this->userEmail = str_contains($value, '@') ? $value : throw new InvalidArgumentException('not an email');
                }
            }
        };

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('not an email');

        $this->mapper->map(source: new class {
            public string $userEmail = 'walmir';
        }, target: $target);
    }

    #[Test]
    public function aTargetNothingIsWrittenToComesBackAsItIs(): void
    {
        $target = new Customer();
        $mapped = $this->mapper->map(source: new class {
            public ?string $nickname = null;
        }, target: $target);

        self::assertSame($target, $mapped->object);
        self::assertSame([], $mapped->result->mapped);
        self::assertSame([], $this->applier->applied);
    }

    #[Test]
    public function aNullTheSourceHoldsIsWrittenWhenTheEngineAllowsIt(): void
    {
        $mapper = new AttributeMapper(new MapperEngine(configuration: new MapperConfiguration(allowNullOverwrite: true)), $this->inspector, $this->applier);
        $customer = $mapper->map(source: new class {
            public ?string $nickname = null;
        }, target: new Customer())->object;

        self::assertInstanceOf(Customer::class, $customer);
        self::assertNull($customer->nickname);
    }

    #[Test]
    public function declarationsLeaveAttributesOfOtherClassesAlone(): void
    {
        $declarations = new MapDeclarations(Customer::class);
        $declarations->handleAttribute(propertyName: 'fullName', attribute: new \Attribute(), value: 'x');

        self::assertSame([], $declarations->values());
        self::assertSame([], $declarations->declarations(incoming: true));
        self::assertSame([], $declarations->ignored(incoming: false));
    }

    #[Test]
    public function anUninitializedDeclaredSourcePropertyIsTheInspectorsRefusal(): void
    {
        $this->expectException(FailedInspection::class);

        $this->mapper->map(source: new class {
            #[Map(target: 'fullName')]
            public string $name;
        }, target: new Customer());
    }

    #[Test]
    #[Group('fail-closed')]
    public function privateAndIgnoredPropertiesAreNeverReadNorWritten(): void
    {
        $source = new class {
            public string $name = 'Ana';

            public string $role = 'admin';

            #[Map(ignore: true)]
            public string $password = 's3cr3t';

            private string $token = 's3cr3t';

            public function token(): string
            {
                return $this->token;
            }
        };
        $target = new class {
            public string $name = '';

            public string $password = 'kept';

            public string $token = 'kept';

            #[Map(ignore: true)]
            public string $role = 'member';
        };
        $mapped = $this->mapper->map(source: $source, target: $target);
        $copy = $mapped->object;

        self::assertInstanceOf($target::class, $copy);
        self::assertSame(['kept', 'kept', 'member'], [$copy->password, $copy->token, $copy->role]);
        self::assertNotContains('s3cr3t', $mapped->result->source);
        self::assertSame(['name'], $mapped->result->mappedFields());
    }

    /** The documented 128-character limit also applies to anonymous class paths. */
    private static function quoted(string $identifier): string
    {
        $text = mb_strlen($identifier, 'UTF-8') > 128 ? mb_substr($identifier, 0, 128, 'UTF-8') . '…' : $identifier;

        return json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
