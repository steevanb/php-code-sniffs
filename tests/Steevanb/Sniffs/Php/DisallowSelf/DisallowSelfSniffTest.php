<?php

declare(strict_types=1);

namespace Steevanb\PhpCodeSniffs\Tests\Steevanb\Sniffs\Php\DisallowSelf;

use PHPUnit\Framework\Attributes\DataProvider;
use Steevanb\PhpCodeSniffs\Tests\AbstractSniffTestCase;

class DisallowSelfSniffTest extends AbstractSniffTestCase
{
    private const string ERROR_MESSAGE =
        'Use static:: instead of self:: for public/protected members (Late Static Binding)';

    private const string ERROR_SOURCE = 'Steevanb.Php.DisallowSelf.NotAllowed';

    /** @return array<string, array{string}> */
    public static function constantExpressionDataProvider(): array
    {
        return [
            'class attribute' => [
                <<<'PHP'
                    #[Baz(%s::BAR)]
                    class Foo
                    {
                        public const int BAR = 1;
                    }
                    PHP,
            ],
            'constant attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        #[Baz(%s::BAR)]
                        public const int BAZ = 2;
                    }
                    PHP,
            ],
            'property attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        #[Baz(%s::BAR)]
                        public int $baz;
                    }
                    PHP,
            ],
            'method attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        #[Baz(bar: [%s::BAR])]
                        public function baz() {}
                    }
                    PHP,
            ],
            'parameter attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz(#[Baz(%s::BAR)] $baz) {}
                    }
                    PHP,
            ],
            'closure attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return #[Baz(%s::BAR)] fn () => 1;
                        }
                    }
                    PHP,
            ],
            'constant' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public const int BAZ = %s::BAR;
                    }
                    PHP,
            ],
            'constant in an array' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        final protected const array BAZ = [1 => [%s::BAR]];
                    }
                    PHP,
            ],
            'interface constant' => [
                <<<'PHP'
                    interface Foo
                    {
                        public const int BAR = 1;
                        public const int BAZ = %s::BAR;
                    }
                    PHP,
            ],
            'trait constant' => [
                <<<'PHP'
                    trait Foo
                    {
                        public const int BAR = 1;
                        public const int BAZ = %s::BAR;
                    }
                    PHP,
            ],
            'enum constant' => [
                <<<'PHP'
                    enum Foo
                    {
                        public const int BAR = 1;
                        public const int BAZ = %s::BAR;
                    }
                    PHP,
            ],
            'enum case' => [
                <<<'PHP'
                    enum Foo: int
                    {
                        public const int BAR = 1;

                        case BAZ = %s::BAR;
                    }
                    PHP,
            ],
            'anonymous class constant' => [
                <<<'PHP'
                    new class {
                        public const int BAR = 1;
                        public const int BAZ = %s::BAR;
                    };
                    PHP,
            ],
            'property' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz = %s::BAR;
                    }
                    PHP,
            ],
            'static property' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public static int $baz = %s::BAR;
                    }
                    PHP,
            ],
            'property with a hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz = %s::BAR {
                            get => $this->baz;
                        }
                    }
                    PHP,
            ],
            'property after a hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $foo {
                            get => 1;
                        }

                        public int $baz = %s::BAR;
                    }
                    PHP,
            ],
            'property after a method' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function foo() {}

                        public int $baz = %s::BAR;
                    }
                    PHP,
            ],
            'method parameter' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz($baz = %s::BAR) {}
                    }
                    PHP,
            ],
            'promoted property' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function __construct(public int $baz = %s::BAR) {}
                    }
                    PHP,
            ],
            'closure parameter' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return function ($baz = %s::BAR) {};
                        }
                    }
                    PHP,
            ],
            'arrow function parameter' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return fn ($baz = %s::BAR) => 1;
                        }
                    }
                    PHP,
            ],
        ];
    }

    /** @return array<string, array{string}> */
    public static function runtimeCodeDataProvider(): array
    {
        return [
            'method' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return %s::BAR;
                        }
                    }
                    PHP,
            ],
            'static method' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public static function baz()
                        {
                            return %s::BAR;
                        }
                    }
                    PHP,
            ],
            'trait method' => [
                <<<'PHP'
                    trait Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return %s::BAR;
                        }
                    }
                    PHP,
            ],
            'enum method' => [
                <<<'PHP'
                    enum Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return %s::BAR;
                        }
                    }
                    PHP,
            ],
            'method after an attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        #[Baz]
                        public function baz()
                        {
                            return %s::BAR;
                        }
                    }
                    PHP,
            ],
            'call argument' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            strlen(%s::BAR);
                        }
                    }
                    PHP,
            ],
            'static call argument' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            static::foo(%s::BAR);
                        }
                    }
                    PHP,
            ],
            'static variable' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            static $baz = %s::BAR;
                        }
                    }
                    PHP,
            ],
            'condition' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            if (%s::BAR === 1) {
                                return 1;
                            }
                        }
                    }
                    PHP,
            ],
            'match' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return match (1) { %s::BAR => 1 };
                        }
                    }
                    PHP,
            ],
            'closure' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return static function () { return %s::BAR; };
                        }
                    }
                    PHP,
            ],
            'arrow function' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return static fn () => %s::BAR;
                        }
                    }
                    PHP,
            ],
            'arrow function after an attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return #[Baz] fn () => %s::BAR;
                        }
                    }
                    PHP,
            ],
            'anonymous class argument' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function baz()
                        {
                            return new class(%s::BAR) {};
                        }
                    }
                    PHP,
            ],
            'arrow property hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            get => %s::BAR;
                        }
                    }
                    PHP,
            ],
            'second arrow property hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            get => 1;
                            set => %s::BAR;
                        }
                    }
                    PHP,
            ],
            'final property hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            final get => %s::BAR;
                        }
                    }
                    PHP,
            ],
            'property hook after an attribute' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            #[Baz]
                            get => %s::BAR;
                        }
                    }
                    PHP,
            ],
            'property hook with a body' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            get {
                                return %s::BAR;
                            }
                        }
                    }
                    PHP,
            ],
            'static call in a property hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            get {
                                static::foo(%s::BAR);

                                return 1;
                            }
                        }
                    }
                    PHP,
            ],
            'static closure in a property hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public int $baz {
                            get {
                                static fn () => %s::BAR;

                                return 1;
                            }
                        }
                    }
                    PHP,
            ],
            'promoted property hook' => [
                <<<'PHP'
                    class Foo
                    {
                        public const int BAR = 1;

                        public function __construct(
                            public int $baz = 1 {
                                get => %s::BAR;
                            },
                        ) {}
                    }
                    PHP,
            ],
        ];
    }

    protected static function getSniffName(): string
    {
        return 'Steevanb.Php.DisallowSelf';
    }

    /** @var list<string> */
    private array $files = [];

    public function testSelfCallPublicMethodIsDisallowed(): void
    {
        static::assertError('SelfCallPublicMethod.php', 15, self::ERROR_MESSAGE, self::ERROR_SOURCE);
    }

    public function testSelfCallProtectedMethodIsDisallowed(): void
    {
        static::assertError('SelfCallProtectedMethod.php', 15, self::ERROR_MESSAGE, self::ERROR_SOURCE);
    }

    public function testSelfCallPrivateMethodIsAllowed(): void
    {
        static::assertNoErrors('SelfCallPrivateMethod.php');
    }

    public function testSelfInFunctionParameterIsAllowed(): void
    {
        static::assertNoErrors('SelfInFunctionParameter.php');
    }

    public function testStaticCallPublicMethodIsAllowed(): void
    {
        static::assertNoErrors('StaticCallPublicMethod.php');
    }

    public function testSelfAccessPublicConstantIsDisallowed(): void
    {
        static::assertError('SelfAccessPublicConstant.php', 13, self::ERROR_MESSAGE, self::ERROR_SOURCE);
    }

    public function testSelfAccessProtectedConstantIsDisallowed(): void
    {
        static::assertError('SelfAccessProtectedConstant.php', 13, self::ERROR_MESSAGE, self::ERROR_SOURCE);
    }

    public function testSelfAccessPrivateConstantIsAllowed(): void
    {
        static::assertNoErrors('SelfAccessPrivateConstant.php');
    }

    public function testSelfAccessPropertyIsAllowed(): void
    {
        static::assertNoErrors('SelfAccessProperty.php');
    }

    #[DataProvider('constantExpressionDataProvider')]
    public function testSelfIsAllowedWherePhpForbidsStatic(string $code): void
    {
        $selfFile = $this->createFile(sprintf($code, 'self'));

        static::assertStringContainsString(
            '"static::" is not allowed in compile-time constants',
            $this->lint($this->createFile(sprintf($code, 'static')))
        );
        static::assertStringStartsWith('No syntax errors detected', $this->lint($selfFile));
        static::assertSame([], static::getErrorsForFile($selfFile));
    }

    #[DataProvider('runtimeCodeDataProvider')]
    public function testStaticIsRequiredWherePhpAllowsIt(string $code): void
    {
        $selfFile = $this->createFile(sprintf($code, 'self'));
        $staticFile = $this->createFile(sprintf($code, 'static'));

        static::assertStringStartsWith('No syntax errors detected', $this->lint($selfFile));
        static::assertStringStartsWith('No syntax errors detected', $this->lint($staticFile));
        static::assertSame([self::ERROR_SOURCE], array_column(static::getErrorsForFile($selfFile), 'source'));
        static::assertSame([], static::getErrorsForFile($staticFile));
    }

    public function testFixerSelfCallPublicMethod(): void
    {
        static::assertFixerResult('SelfCallPublicMethod.php', 'SelfCallPublicMethodFixed.php');
    }

    public function testFixerSelfCallProtectedMethod(): void
    {
        static::assertFixerResult('SelfCallProtectedMethod.php', 'SelfCallProtectedMethodFixed.php');
    }

    public function testFixerSelfAccessPublicConstant(): void
    {
        static::assertFixerResult('SelfAccessPublicConstant.php', 'SelfAccessPublicConstantFixed.php');
    }

    public function testFixerSelfAccessProtectedConstant(): void
    {
        static::assertFixerResult('SelfAccessProtectedConstant.php', 'SelfAccessProtectedConstantFixed.php');
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->files);
        $this->files = [];
    }

    private function createFile(string $code): string
    {
        $directory = dirname(__DIR__, 5) . '/var/disallow-self';
        if (is_dir($directory) === false) {
            @mkdir($directory, 0777, true);
        }

        $file = $directory . '/' . uniqid('', true) . '.php';
        file_put_contents($file, "<?php\n\n" . $code . "\n");
        $this->files[] = $file;

        return $file;
    }

    private function lint(string $file): string
    {
        exec(sprintf('%s -d display_errors=1 -d log_errors=0 -l %s 2>&1', PHP_BINARY, escapeshellarg($file)), $output);

        return trim(implode("\n", $output));
    }
}
