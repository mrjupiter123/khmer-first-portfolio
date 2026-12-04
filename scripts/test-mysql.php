<?php
// Uses the ignored local .env, but forces a separate test schema. Never use the application schema.
require __DIR__.'/../vendor/autoload.php';
$values=Dotenv\Dotenv::parse(file_get_contents(__DIR__.'/../.env'));
foreach (['DB_HOST','DB_PORT','DB_USERNAME','DB_PASSWORD'] as $key) {
    putenv($key.'='.($values[$key] ?? '')); $_ENV[$key]=$values[$key] ?? ''; $_SERVER[$key]=$values[$key] ?? '';
}
foreach (['DB_CONNECTION'=>'mysql','DB_DATABASE'=>'khmer_portfolio_test','DB_URL'=>''] as $key=>$value) {
    putenv($key.'='.$value); $_ENV[$key]=$value; $_SERVER[$key]=$value;
}
chdir(__DIR__.'/..');
putenv('EXPECTED_DB_DRIVER=mysql');
exit((new PHPUnit\TextUI\Application)->run(['phpunit','--configuration','phpunit.xml']));
