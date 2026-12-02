<?php

declare(strict_types=1);

namespace Componenta\Templater\App\Tests;

use ArrayIterator;
use Componenta\Config\Config;
use Componenta\Config\Environment;
use Componenta\Config\Exception\InvalidContainerValueException;
use Componenta\Stdlib\PathResolver;
use Componenta\Stdlib\PathResolverInterface;
use Componenta\Templater\App\ConfigKey;
use Componenta\Templater\App\Factory\EngineFactory;
use Componenta\Templater\App\Factory\RendererFactory;
use Componenta\Templater\Engine;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use stdClass;
use Stringable;

final class EngineFactoryTest extends TestCase
{
    #[DataProvider('invalidOptions')]
    public function testInvalidOptionIdentifiesTheConfigurationField(array $config, string $field): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("renderer.$field");
        $this->createEngine($config);
    }

    public static function invalidOptions(): iterable
    {
        yield 'templates path' => [[ConfigKey::TEMPLATES_DIR => []], 'templates_dir'];
        yield 'extension' => [[ConfigKey::EXTENSION => []], 'ext'];
        yield 'folders option' => [[ConfigKey::FOLDERS => 42], 'templates_folders'];
        yield 'folder path' => [[ConfigKey::FOLDERS => ['mail' => []]], 'templates_folders.mail'];
        yield 'functions option' => [[ConfigKey::FUNCTIONS => 'salutation'], 'functions'];
    }

    public function testPreservesPlatesCallbackValidation(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Not a valid function callback.');
        $this->createEngine([ConfigKey::FUNCTIONS => ['salutation' => false]]);
    }

    public function testPreservesNullDefaults(): void
    {
        $engine = $this->createEngine([
            ConfigKey::TEMPLATES_DIR => null,
            ConfigKey::EXTENSION => null,
            ConfigKey::FOLDERS => null,
            ConfigKey::FUNCTIONS => null,
        ]);

        self::assertSame('Hello Ada &lt;3', trim($engine->render('welcome', ['name' => 'Ada <3'])));
    }

    public function testAcceptsIterableOptionsAndStringablePaths(): void
    {
        $folder = new class implements Stringable {
            public function __toString(): string
            {
                return 'custom/mail';
            }
        };
        $engine = $this->createEngine([
            ConfigKey::TEMPLATES_DIR => 'custom',
            ConfigKey::EXTENSION => 'tpl',
            ConfigKey::FOLDERS => new ArrayIterator([7 => $folder]),
            ConfigKey::FUNCTIONS => (object) [
                'salutation' => static fn(string $name): string => 'Dear ' . $name,
            ],
        ]);

        self::assertSame('Dear Ada', trim($engine->render('7::message', ['name' => 'Ada'])));
    }

    #[DataProvider('invalidServices')]
    public function testRejectsWrongContainerServiceTypes(string $factory, string $service): void
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturnCallback(static fn(string $id): object => match ($id) {
            $service => new stdClass(),
            Config::class => new Config([], new Environment([])),
        });

        $this->expectException(InvalidContainerValueException::class);
        $this->expectExceptionMessage($service);
        (new $factory())($container);
    }

    public static function invalidServices(): iterable
    {
        yield 'config' => [EngineFactory::class, Config::class];
        yield 'paths' => [EngineFactory::class, PathResolverInterface::class];
        yield 'engine' => [RendererFactory::class, Engine::class];
    }

    private function createEngine(array $config): Engine
    {
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturnMap([
            [Config::class, new Config([ConfigKey::ROOT => $config], new Environment([]))],
            [PathResolverInterface::class, new PathResolver(__DIR__ . '/fixtures')],
        ]);

        return (new EngineFactory())($container);
    }
}
