<?php
use PhpParser\Error;
use PhpParser\ParserFactory;

require_once 'vendor/autoload.php';


$code = "";
$f = fopen( 'php://stdin', 'r' );

while( $line = fgets( $f ) ) {
    $code .= $line;
}

fclose( $f );

$parser = (new ParserFactory())->createForNewestSupportedVersion();
try {
    $ast = $parser->parse($code);
} catch (Error $error) {
    echo "Parse error: {$error->getMessage()}\n";
    return;
}

echo json_encode($ast);