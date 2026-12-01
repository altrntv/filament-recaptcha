<?php

use Rector\Config\RectorConfig;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use RectorLaravel\Rector\MethodCall\ContainerBindConcreteWithClosureOnlyRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
    ])
    ->withComposerBased(laravel: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
    )
    ->withPhpSets()
    ->withSkip([
        // Crashes on `is_callable([parent::class, 'onValidationError'])` in
        // src/Concerns/InteractsWithRecaptcha.php (Rector cannot resolve `parent`
        // in a trait), and a path-scoped skip does not prevent it. That array is
        // a runtime check anyway, not a callable to convert.
        ArrayToFirstClassCallableRector::class,
        // The Livewire test macros call each other through `$this` (the Testable),
        // with arguments Rector matches against the mixin's argument-less
        // methods and wrongly strips.
        RemoveExtraParametersRector::class => [
            __DIR__ . '/src/Testing/TestsRecaptcha.php',
        ],
        ContainerBindConcreteWithClosureOnlyRector::class,
    ]);
