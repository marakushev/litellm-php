<?php

declare(strict_types=1);

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;

/** @var \LiteLlm\Client\LiteLlmClientInterface $client */
$client = require __DIR__ . '/bootstrap.php';
$response = $client->chat()->create(new ChatRequest([
    Message::system('Answer briefly.'),
    Message::user($argv[1] ?? 'Explain dependency injection.'),
]));
echo ($response->firstChoice()->message->text() ?? '') . PHP_EOL;
