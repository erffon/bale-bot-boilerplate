<?php
declare(strict_types=1);

// Every immediate subdirectory containing main.php is a feature. Keep this
// discovery in bootstrap so feature files are loaded once, not for each update.
$featureFiles = glob(__DIR__ . '/*/main.php') ?: [];
sort($featureFiles, SORT_STRING);

$features = [];
foreach ($featureFiles as $featureFile) {
    // Each main.php must return a callable that accepts (UpdateContext, BotRuntime)
    // and returns true when it handles the update, or false to pass it on.
    $feature = require $featureFile;
    if (!is_callable($feature)) {
        throw new UnexpectedValueException(sprintf(
            'Bot feature entry point must return a callable: %s',
            $featureFile,
        ));
    }
    $features[] = $feature;
}

return $features;
