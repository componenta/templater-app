# Componenta Templater App

Application integration for `componenta/templater`. It registers the template engine, renderer, bootloader, static `View` helper, and global `view()` function.

## Installation

```bash
composer require componenta/templater-app
```

The package exposes `Componenta\Templater\App\ConfigProvider` through Composer metadata and autoloads `src/functions.php`.

## Registered Services

`EngineFactory` and `RendererFactory` accept `Componenta\Config\ContainerValue` from Config 4.1. The engine reads the renderer settings from `$container->config`. Factories and `ViewBootloader` resolve typed services through `service()`. Invalid path resolver and engine services raise `InvalidContainerValueException`.

`Componenta\Templater\App\ConfigProvider` registers:

| Service or key | Registration |
|---|---|
| `Componenta\Templater\Engine` | `EngineFactory`, using template config and `PathResolverInterface`. |
| `Componenta\Templater\RendererInterface` | `RendererFactory`, wrapping the registered engine. |
| `ViewBootloader` | Autowired bootloader. |
| `AppConfigKey::BOOTLOADERS` | Adds `ViewBootloader` so `View` receives the renderer during application boot. |

## Configuration

Template settings are read from the `renderer` config section:

```php
use Componenta\Templater\App\ConfigKey;

return [
    ConfigKey::ROOT => [
        ConfigKey::TEMPLATES_DIR => 'templates',
        ConfigKey::EXTENSION => 'phtml',
        ConfigKey::FOLDERS => [
            'mail' => 'templates/mail',
        ],
        ConfigKey::FUNCTIONS => [
            'asset' => static fn(string $path): string => '/assets/' . ltrim($path, '/'),
        ],
    ],
];
```

Paths are resolved through `PathResolverInterface`. The default template directory is `templates`, and the default extension is `phtml`.
Unset and `null` values use the defaults. Folder and function options accept arrays, iterables and objects with public entries. Path or extension values that cannot be converted to strings fail with the name of the configuration option. Each function must be callable from outside the factory. The factory throws `LogicException` during engine creation for invalid callbacks, including private factory methods and abstract magic handlers. Plates validates the registered names.

## Runtime Behavior

`ViewBootloader` runs in HTTP and CLI scopes. It gets `RendererInterface` from the container and installs it into `View::setRenderer()`. After boot, code can call:

```php
echo view('welcome', ['name' => 'Componenta']);
echo Componenta\Templater\App\View::render('welcome');
```

Calling `view()` or `View::render()` before a renderer has been installed throws `LogicException`. The most recently installed renderer is available to the global helper for the rest of the process or until the next installation. In a worker hosting multiple applications, inject `RendererInterface` to render with the matching application's configuration.

## Boundary

The package wires templates into an application. The renderer comes from `componenta/templater`. Paths come from `componenta/path-resolver`. Configure template paths and helpers in trusted application configuration. Use the template's escaping function for untrusted values inserted in HTML.
