<?php

declare(strict_types=1);

namespace Componenta\Templater\App\Tests;

use Componenta\App\Boot\BootContext;
use Componenta\App\Scope;
use Componenta\Config\Config;
use Componenta\Config\ConfigKey as DependencyConfigKey;
use Componenta\Config\DependencyDefinitions;
use Componenta\Config\Environment;
use Componenta\DI\ContainerFactory;
use Componenta\Stdlib\PathResolver;
use Componenta\Stdlib\PathResolverInterface;
use Componenta\Templater\App\ConfigKey;
use Componenta\Templater\App\ConfigProvider;
use Componenta\Templater\App\View;
use Componenta\Templater\App\ViewBootloader;
use Componenta\Templater\RendererInterface;
use LogicException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class RenderingIntegrationTest extends TestCase
{
    public function testRendersConfiguredViewsAfterApplicationBoot(): void
    {
        try {
            \view('welcome');
            self::fail('Expected an exception before application boot');
        } catch (LogicException $error) {
            self::assertSame('View renderer is not configured.', $error->getMessage());
        }

        $this->bootDefaultRenderer();
        $this->bootCustomizedRenderer();
    }

    private function bootDefaultRenderer(): void
    {
        $config = (new ConfigProvider())();
        $dependencies = $config[DependencyConfigKey::DEPENDENCIES];
        $dependencies[DependencyConfigKey::SERVICES][PathResolverInterface::class] = new PathResolver(__DIR__ . '/fixtures');
        $container = (new ContainerFactory())->create(
            new Config($config, new Environment([])),
            new DependencyDefinitions($dependencies),
        );
        $boot = $container->service(ViewBootloader::class);
        $http = new BootContext($container, Scope::HTTP, new stdClass());

        self::assertTrue($boot->supports($http));
        self::assertFalse($boot->supports(new BootContext($container, Scope::WEBSOCKET, new stdClass())));
        $boot->boot($http);

        self::assertSame('Hello Ada &lt;3', trim(\view('welcome', ['name' => 'Ada <3'])));
    }

    private function bootCustomizedRenderer(): void
    {
        $provider = (new ConfigProvider())();
        $dependencies = $provider[DependencyConfigKey::DEPENDENCIES];
        $dependencies[DependencyConfigKey::SERVICES][PathResolverInterface::class] = new PathResolver(__DIR__ . '/fixtures');
        $provider[ConfigKey::ROOT] = [
            ConfigKey::TEMPLATES_DIR => 'custom',
            ConfigKey::EXTENSION => 'tpl',
            ConfigKey::FOLDERS => ['mail' => 'custom/mail'],
            ConfigKey::FUNCTIONS => ['salutation' => static fn (string $name): string => 'Dear ' . $name],
        ];
        $container = (new ContainerFactory())->create(
            new Config($provider, new Environment([])),
            new DependencyDefinitions($dependencies),
        );
        $boot = $container->service(ViewBootloader::class);
        $cli = new BootContext($container, Scope::CLI, new stdClass());

        self::assertTrue($boot->supports($cli));
        $boot->boot($cli);

        self::assertSame('Dear Ada', trim(View::render('mail::message', ['name' => 'Ada'])));
        self::assertSame('Dear Lin', trim($container->service(RendererInterface::class)->render('mail::message', ['name' => 'Lin'])));
    }
}
