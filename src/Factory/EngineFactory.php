<?php

declare(strict_types=1);

namespace Componenta\Templater\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Reflection\CallableInspector;
use Componenta\Stdlib\PathResolverInterface;
use Componenta\Templater\App\ConfigKey;
use Componenta\Templater\Engine;
use InvalidArgumentException;
use LogicException;
use Stringable;

final readonly class EngineFactory
{
    public function __invoke(ContainerValue $container): Engine
    {
        $settings = $container->config->array(ConfigKey::ROOT, []);
        $paths = $container->service(PathResolverInterface::class);

        $directory = $this->asString($settings[ConfigKey::TEMPLATES_DIR] ?? 'templates', ConfigKey::TEMPLATES_DIR);
        $extension = $this->asString($settings[ConfigKey::EXTENSION] ?? 'phtml', ConfigKey::EXTENSION);
        $folders = $this->entries($settings[ConfigKey::FOLDERS] ?? [], ConfigKey::FOLDERS);
        $functions = $this->entries($settings[ConfigKey::FUNCTIONS] ?? [], ConfigKey::FUNCTIONS);

        $engine = new Engine($paths->resolve($directory), $extension);

        foreach ($folders as $name => $folder) {
            $alias = $this->asString($name, ConfigKey::FOLDERS);
            $path = $this->asString($folder, ConfigKey::FOLDERS . '.' . $alias);
            $engine->addFolder($alias, $paths->resolve($path));
        }

        foreach ($functions as $name => $function) {
            $alias = $this->asString($name, ConfigKey::FUNCTIONS);
            $callback = CallableInspector::tryInspect($function)
                ?? throw new LogicException('Not a valid function callback.');
            $engine->registerFunction($alias, $callback);
        }

        return $engine;
    }

    private function asString(mixed $value, string $key): string
    {
        if ($value === null || is_scalar($value) || $value instanceof Stringable) {
            return (string) $value;
        }

        throw new InvalidArgumentException(sprintf('Template renderer option "%s.%s" must be string-convertible.', ConfigKey::ROOT, $key));
    }

    /** @return iterable<mixed, mixed> */
    private function entries(mixed $value, string $key): iterable
    {
        if (is_iterable($value)) {
            return $value;
        }
        if (is_object($value)) {
            return get_object_vars($value);
        }

        throw new InvalidArgumentException(sprintf('Template renderer option "%s.%s" must provide named entries.', ConfigKey::ROOT, $key));
    }
}
