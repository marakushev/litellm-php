<?php

declare(strict_types=1);

/** @var \LiteLlm\Client\LiteLlmClientInterface $client */
$client = require __DIR__ . '/bootstrap.php';
foreach ($client->models()->list()->data as $model) {
    echo $model->id . PHP_EOL;
}
