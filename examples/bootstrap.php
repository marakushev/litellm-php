<?php

declare(strict_types=1);

use LiteLlm\Client\LiteLlmClient;

require dirname(__DIR__) . '/vendor/autoload.php';

$key = getenv('LITELLM_API_KEY');
if ($key === false || $key === '') {
    throw new RuntimeException('Set LITELLM_API_KEY before running an example.');
}
return new LiteLlmClient(
    baseUri: getenv('LITELLM_BASE_URI') ?: 'http://localhost:4000/v1',
    apiKey: $key,
    defaultModel: getenv('LITELLM_MODEL') ?: 'assistant',
);
