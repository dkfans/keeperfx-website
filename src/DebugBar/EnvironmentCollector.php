<?php

namespace App\DebugBar;

use App\Config\Config;
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\Renderable;

// 2. Implement the interface
class EnvironmentCollector extends DataCollector implements Renderable
{
    public function collect(): array
    {
        $data = [];

        foreach (Config::get('env.safe_vars') as $key) {
            $data[$key] = $_ENV[$key];
        }

        return $data;
    }

    public function getName(): string
    {
        return 'environment';
    }

    public function getWidgets(): array
    {
        return [
            'environment' => [
                'icon'    => 'tags',
                'widget'  => 'PhpDebugBar.Widgets.VariableListWidget',
                'map'     => 'environment',
                'default' => '{}',
                // 'badge'   => \count($this->container->get(Session::class)),
            ],
        ];
    }
}
