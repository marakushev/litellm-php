<?php

declare(strict_types=1);

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;

/** @var \LiteLlm\Client\LiteLlmClientInterface $client */
$client = require __DIR__ . '/bootstrap.php';
$stream = $client->chat()->stream(new ChatRequest([Message::user($argv[1] ?? 'Tell a short story.')]));
try {
    foreach ($stream as $chunk) {
        foreach ($chunk->choices as $choice) {
            echo $choice->text ?? '';
        }
    }
} finally {
    $stream->close();
}
echo PHP_EOL;
