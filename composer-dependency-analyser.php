<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;

// The `Yii` class is not autoloadable by Composer, so it is loaded manually
// to be resolved by reflection and attributed to the `yiisoft/yii2` package.
require __DIR__ . '/vendor/yiisoft/yii2/Yii.php';

return new Configuration();
