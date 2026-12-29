<?php

/**
 * Application config for PHPStan only: declares the optional components the package uses.
 */

use pheme\settings\components\Settings;

return [
    'components' => [
        'settings' => [
            'class' => Settings::class,
        ],
    ],
];
