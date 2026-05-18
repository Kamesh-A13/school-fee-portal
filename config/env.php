<?php
/**
 * .env Parser
 * Loads key=value pairs from .env into $_ENV and getenv()
 * PHP 7.4 compatible
 */
function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        // Skip comments and empty lines
        if ($line === '' || $line[0] === '#') continue;
        // Split on first = only
        $eqPos = strpos($line, '=');
        if ($eqPos === false) continue;
        $key = trim(substr($line, 0, $eqPos));
        $val = trim(substr($line, $eqPos + 1));
        // Strip surrounding quotes
        if (strlen($val) >= 2 && ($val[0] === '"' || $val[0] === "'") && $val[0] === $val[strlen($val)-1]) {
            $val = substr($val, 1, -1);
        }
        $_ENV[$key] = $val;
        putenv("{$key}={$val}");
    }
}

function env(string $key, $default = null) {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}
