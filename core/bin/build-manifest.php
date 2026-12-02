<?php

declare(strict_types=1);

/*
 * Writes core/MANIFEST: a SHA-256 hash of every file in core/. Run it in the core repo before tagging a
 * release, never inside a site. The layout check compares a site's core/ against this list, so an edit
 * to core inside a site fails the check.
 *
 *   php core/bin/build-manifest.php
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/manifest-lib.php';

$core = dirname(__DIR__);
$hashes = core_manifest_hashes($core);
$lines = [];
foreach ($hashes as $path => $hash) {
    $lines[] = "$hash  $path";
}
file_put_contents($core . '/MANIFEST', implode("\n", $lines) . "\n");
echo 'Wrote core/MANIFEST (' . count($lines) . " files).\n";
