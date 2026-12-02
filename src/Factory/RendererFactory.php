<?php

declare(strict_types=1);

namespace Componenta\Templater\App\Factory;

use Componenta\Config\Exception\InvalidContainerValueException;
use Componenta\Templater\Engine;
use Componenta\Templater\Renderer;
use Psr\Container\ContainerInterface;

final readonly class RendererFactory
{
    public function __invoke(ContainerInterface $container): Renderer
    {
        $engine = $container->get(Engine::class);
        if (!$engine instanceof Engine) {
            throw InvalidContainerValueException::forService(Engine::class, Engine::class, $engine);
        }

        return new Renderer($engine);
    }
}
