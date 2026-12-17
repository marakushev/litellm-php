<?php

declare(strict_types=1);

use LiteLlm\Client\Embeddings\EmbeddingRequest;

/** @var \LiteLlm\Client\LiteLlmClientInterface $client */
$client = require __DIR__ . '/bootstrap.php';
$response = $client->embeddings()->create(new EmbeddingRequest(
    input: [$argv[1] ?? 'A document to embed'],
    model: getenv('LITELLM_EMBEDDING_MODEL') ?: 'embeddings',
));
echo json_encode($response->toArray(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . PHP_EOL;
