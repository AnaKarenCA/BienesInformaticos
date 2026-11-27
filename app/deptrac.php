<?php

declare(strict_types=1);

use Deptrac\Deptrac\Contract\Config\Collector\DirectoryConfig;
use Deptrac\Deptrac\Contract\Config\DeptracConfig;
use Deptrac\Deptrac\Contract\Config\Layer;
use Deptrac\Deptrac\Contract\Config\Ruleset;

return static function (DeptracConfig $config): void {
    $config
        ->paths(__DIR__ . '/controllers', __DIR__ . '/models', __DIR__ . '/classes')
        ->excludeFiles('#.*test.*#')
        ->layers(
            $controller = Layer::withName('Controller')->collectors(
                DirectoryConfig::create('controllers/.*'),
            ),
            $model = Layer::withName('Model')->collectors(
                DirectoryConfig::create('models/.*'),
            ),
            $service = Layer::withName('Service')->collectors(
                DirectoryConfig::create('classes/.*Service\.php'),
            ),
            $core = Layer::withName('Core')->collectors(
                DirectoryConfig::create('classes/.*'),
            ),
        )
        ->rulesets(
            Ruleset::forLayer($controller)->accesses($model, $service, $core),
            Ruleset::forLayer($service)->accesses($model, $core),
            Ruleset::forLayer($model)->accesses($core),
            Ruleset::forLayer($core)->accesses($model),
        )
    ;
};
