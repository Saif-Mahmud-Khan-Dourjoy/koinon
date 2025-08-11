   <?php
    // Tell your code "we're in analysis mode" (if you ever want to guard anything)
    define('PHPSTAN_RUNNING', true);

    // Optional: some projects check this constant
    define('koinon_cms', true);

    // Load only the stubs — do NOT include real app files here
    require __DIR__ . '/stubs/phpstan-stubs.php';
