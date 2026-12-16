<?php

// Runs the app from the project root while public/ stays private.
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/public/index.php';
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];

// Normalize SCRIPT_NAME / PHP_SELF casing to match REQUEST_URI prefix on Windows.
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI'])) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    if ($scriptDir !== '/' && $scriptDir !== '.') {
        $len = strlen($scriptDir);
        $requestPrefix = substr($_SERVER['REQUEST_URI'], 0, $len);
        if (strcasecmp($scriptDir, $requestPrefix) === 0 && $scriptDir !== $requestPrefix) {
            $_SERVER['SCRIPT_NAME'] = $requestPrefix . substr($_SERVER['SCRIPT_NAME'], $len);
            $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
        }
    }
}

chdir(__DIR__.'/public');

require __DIR__.'/public/index.php';
