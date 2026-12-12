<?php

declare(strict_types=1);

namespace Componenta\Templater\App\Factory;

use Componenta\Config\ContainerValue;
use Componenta\Templater\Engine;
use Componenta\Templater\Renderer;

final readonly class RendererFactory
{
    public function __invoke(ContainerValue $container): Renderer
    {
        return new Renderer($container->service(Engine::class));
    }
}
