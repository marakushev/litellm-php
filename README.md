# LiteLLM PHP — 0.1.0

English · [Русский](README.ru.md)

A standalone, typed PHP client for **LiteLLM Proxy**, with an optional Symfony Bundle.
PHP **8.2+**, Symfony **7.4 / 8.x**. This is a community project, not an official LiteLLM SDK.

| Package | Purpose |
| --- | --- |
| `litellm-php/client` | Chat completions, SSE streaming, tool calls, structured output parameters, embeddings and models |
| `litellm-php/symfony-bundle` | Configuration, dependency injection and named clients |

**Release status:** Download the client and Symfony Bundle archives from [GitHub Releases](https://github.com/marakushev/litellm-php/releases/tag/v0.1.0). Both packages are available on Packagist. No Flex recipe is published; register the Bundle manually.

## Install from Packagist

For standalone PHP:

```sh
composer require 'litellm-php/client:^0.1'
```

For Symfony, install the Bundle. Composer installs the client as a dependency.

```sh
composer require 'litellm-php/symfony-bundle:^0.1'
```

[PHP client on Packagist](https://packagist.org/packages/litellm-php/client) · [Symfony Bundle on Packagist](https://packagist.org/packages/litellm-php/symfony-bundle)

## Develop locally

```sh
composer install
composer check
```

The root Composer project installs both packages through local path repositories. Commit `composer.lock` with the eventual first commit for reproducible development. Consumers of the library resolve their own dependency versions.

## Install a local development checkout

Add a path repository pointing to your checkout's packages (replace the path):

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "/absolute/path/to/litellm-libary/packages/*",
            "options": {
                "versions": {
                    "litellm-php/client": "0.1.x-dev",
                    "litellm-php/symfony-bundle": "0.1.x-dev"
                }
            }
        }
    ]
}
```

For plain PHP:

```sh
composer require 'litellm-php/client:^0.1@dev'
```

For Symfony:

```sh
composer require 'litellm-php/symfony-bundle:^0.1@dev'
```

Use these path repositories when testing local changes to the library.

## Plain PHP

```php
use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\LiteLlmClient;

$client = new LiteLlmClient(
    baseUri: 'http://localhost:4000/v1',
    apiKey: $_ENV['LITELLM_API_KEY'],
    defaultModel: 'assistant',
);

$response = $client->chat()->create(new ChatRequest(
    messages: [Message::system('Answer briefly.'), Message::user('What is DI?')],
));

echo $response->firstChoice()->message->text() ?? '';
```

`baseUri` is the complete API root, **including `/v1`** if your deployment uses it. Custom prefixes are preserved; the client appends resource paths without guessing a version. Model names are aliases configured in your Proxy. An explicit request model overrides `defaultModel`.

Symfony HttpClient works without the Symfony framework. Inject any implementation of Symfony Contracts `HttpClientInterface` for custom HTTP behavior and testing.

## Symfony

Register the Bundle in `config/bundles.php`:

```php
return [
    // Existing bundles...
    LiteLlm\Bundle\LiteLlmBundle::class => ['all' => true],
];
```

Configure `config/packages/litellm.yaml`:

```yaml
litellm:
    default_client: main
    clients:
        main:
            base_uri: '%env(LITELLM_BASE_URI)%'
            api_key: '%env(LITELLM_API_KEY)%'
            default_model: assistant
            timeout: 60
            max_duration: 180
        embeddings:
            base_uri: '%env(LITELLM_BASE_URI)%'
            api_key: '%env(LITELLM_API_KEY)%'
            default_model: embeddings
```

Enable FrameworkBundle's HTTP client (`framework.http_client: ~`) if it is not already enabled. Store actual credentials in environment variables or Symfony secrets.

Inject `LiteLlm\Client\LiteLlmClientInterface` for the default client. Select another client with `#[Autowire(service: 'litellm.client.embeddings')]`. See the [complete configuration guide](docs/symfony.md).

## Streaming

```php
$stream = $client->chat()->stream(new ChatRequest(
    messages: [Message::user('Explain dependency injection.')],
));

try {
    foreach ($stream as $chunk) {
        foreach ($chunk->choices as $choice) {
            echo $choice->text ?? '';
        }
        // $chunk->usage can appear in a separate event with no choices.
    }
} finally {
    $stream->close();
}
```

Streams are single-use and unbuffered. Always close in `finally`, particularly after breaking the loop. Tool argument fragments must be joined by choice index and tool-call index before decoding. A stream ending without `[DONE]` raises `ProtocolException`; partial output is not presented as a completed response. See [streaming and errors](docs/client.md#streaming).

## Scope

- Typed chat requests, choices, messages, tool calls, usage and streaming deltas.
- JSON mode and JSON Schema passed through `responseFormat`; no local schema validation or automatic DTO hydration.
- Text and image content parts, request metadata, user IDs and extra provider parameters.
- Embeddings as numeric vectors, single text or a batch; model listing.
- HTTP/API/protocol exceptions, request IDs, optional PSR-3 technical logging.
- Timeouts and per-call options; no built-in retries, conversation storage or tool execution.

Provider routing, fallback models, budgets and server-side retry policies belong in LiteLLM Proxy. Feature availability depends on the configured model and Proxy version. Responses API, audio, image generation, administrative endpoints and Messenger integration are outside 0.1.0.

## Documentation

- [Client API, tools, structured output and errors](docs/client.md)
- [Symfony configuration and custom transports](docs/symfony.md)
- [Architecture and compatibility](docs/architecture.md)
- [Testing and integration](docs/testing.md)
- [Release procedure](docs/releasing.md)
- [Runnable examples](examples/README.md)
- [Changelog](CHANGELOG.md) · [Contributing](CONTRIBUTING.md) · [MIT license](LICENSE)

Protocol references: [LiteLLM endpoints](https://docs.litellm.ai/docs/supported_endpoints), [structured output](https://docs.litellm.ai/docs/completion/json_mode), [streaming](https://docs.litellm.ai/docs/completion/stream).
