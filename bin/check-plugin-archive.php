<?php

// PharData can inspect ZIP members using the PHP runtime already required by Composer.
$archive = new PharData($argv[1]);
$required = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);

foreach ($required as $path => $kind) {
    if ($path === '.' && $kind === 'directory') {
        continue;
    }

    $entry = $archive[$path] ?? null;
    if ($entry && ($kind === 'file' ? $entry->isFile() : $entry->isDir())) {
        continue;
    }

    fwrite(STDERR, "Missing required {$kind} in Composer ZIP: {$path}. Check the manifest and archive exclusions.\n");
    exit(1);
}
