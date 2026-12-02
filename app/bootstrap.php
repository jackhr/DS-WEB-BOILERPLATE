<?php

declare(strict_types=1);

// Loads core (autoloader, .env, config/config.php, error handling) and this site's data functions.
require dirname(__DIR__) . '/core/bootstrap.php';

// One file per table or topic in app/data/, e.g.:
// require __DIR__ . '/data/products.php';
