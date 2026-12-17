# LiteLLM PHP — 0.1.0

[English](README.md) · Русский

Типизированный PHP-клиент для **LiteLLM Proxy** и отдельный Bundle для подключения к Symfony. Клиент работает на **PHP 8.2+**, Bundle поддерживает **Symfony 7.4 и 8.x**. Проект поддерживается сообществом.

| Пакет | Назначение |
| --- | --- |
| `litellm-php/client` | Чат, потоковые ответы по SSE, вызовы инструментов, структурированный вывод, эмбеддинги и список моделей |
| `litellm-php/symfony-bundle` | Конфигурация, внедрение зависимостей и именованные клиенты |

Архивы клиента и Symfony Bundle доступны в [релизе v0.1.0 на GitHub](https://github.com/marakushev/litellm-php/releases/tag/v0.1.0). Оба пакета доступны на Packagist. Bundle регистрируется вручную.

## Установка с Packagist

Для проекта на PHP установите клиент.

```sh
composer require 'litellm-php/client:^0.1'
```

Для Symfony установите Bundle. Composer установит клиент как зависимость.

```sh
composer require 'litellm-php/symfony-bundle:^0.1'
```

[PHP-клиент на Packagist](https://packagist.org/packages/litellm-php/client) · [Symfony Bundle на Packagist](https://packagist.org/packages/litellm-php/symfony-bundle)

## Разработка в этом репозитории

```sh
composer install
composer check
```

Корневой проект Composer подключает оба пакета из каталога `packages/`. Версии зависимостей для разработки зафиксированы в `composer.lock`. При установке библиотеки в другой проект Composer подбирает зависимости с учётом его ограничений.

## Установка из локальной копии репозитория

Добавьте в `composer.json` проекта локальный репозиторий Composer. Замените путь на абсолютный путь к каталогу `packages/` в вашей копии репозитория.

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

Для проекта на PHP выполните команду установки клиента.

```sh
composer require 'litellm-php/client:^0.1@dev'
```

Для Symfony установите Bundle. Он подтянет клиент как зависимость.

```sh
composer require 'litellm-php/symfony-bundle:^0.1@dev'
```

Этот способ пригодится для проверки локальных изменений библиотеки.

## Использование в PHP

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
    messages: [
        Message::system('Отвечай кратко.'),
        Message::user('Что такое внедрение зависимостей?'),
    ],
));

echo $response->firstChoice()->message->text() ?? '';
```

Укажите в `baseUri` полный базовый URL API **вместе с `/v1`**, если ваш Proxy использует этот префикс. Клиент добавляет к указанному адресу путь нужного эндпоинта. В примере `assistant` — псевдоним модели в LiteLLM Proxy. Модель, заданная в запросе, имеет приоритет над `defaultModel`.

Компонент Symfony HttpClient работает в обычном PHP-проекте. Для настройки HTTP-запросов и тестирования можно передать свою реализацию `Symfony\Contracts\HttpClient\HttpClientInterface`.

## Подключение к Symfony

Добавьте Bundle в `config/bundles.php`.

```php
return [
    // Уже зарегистрированные Bundle
    LiteLlm\Bundle\LiteLlmBundle::class => ['all' => true],
];
```

Создайте файл `config/packages/litellm.yaml`.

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

Включите HTTP-клиент FrameworkBundle (`framework.http_client: ~`), если он ещё выключен. Храните ключ в переменной окружения или в Symfony Secrets.

Для клиента по умолчанию укажите тип `LiteLlm\Client\LiteLlmClientInterface` в конструкторе сервиса. Именованный клиент можно выбрать атрибутом `#[Autowire(service: 'litellm.client.embeddings')]`. [Настройка Symfony Bundle](docs/symfony.md)

## Потоковые ответы

```php
$stream = $client->chat()->stream(new ChatRequest(
    messages: [Message::user('Объясни, как работает внедрение зависимостей.')],
));

try {
    foreach ($stream as $chunk) {
        foreach ($chunk->choices as $choice) {
            echo $choice->text ?? '';
        }
        // $chunk->usage может прийти отдельным событием без вариантов ответа.
    }
} finally {
    $stream->close();
}
```

Поток читается один раз, по мере поступления данных. Закрывайте его в `finally`, в том числе при досрочном выходе из цикла. Перед разбором JSON соберите фрагменты аргументов инструмента по индексу варианта ответа и индексу вызова. Если поток оборвётся до события `[DONE]`, клиент выбросит `ProtocolException`. [Потоковые ответы и ошибки](docs/client.md#streaming)

## Возможности версии 0.1.0

- Типизированные запросы и ответы чата, вызовы инструментов, статистика токенов и потоковые фрагменты.
- JSON mode и JSON Schema через `responseFormat`. Проверку ответа по схеме и преобразование в объекты выполняет приложение.
- Текст и изображения на входе, метаданные запросов, идентификаторы пользователей и дополнительные параметры провайдера.
- Эмбеддинги в виде числовых векторов для одного текста или пачки текстов, а также получение списка моделей.
- Исключения для ошибок HTTP, API и протокола, идентификаторы запросов и необязательное техническое логирование через PSR-3.
- Таймауты и настройки отдельных запросов. Историю диалога и выполнение инструментов контролирует приложение.

Маршрутизация, резервные модели, бюджеты и серверные повторы настраиваются в LiteLLM Proxy. Поддержка отдельных возможностей зависит от модели и версии Proxy. Responses API, аудио, генерация изображений, административные эндпоинты и интеграция с Symfony Messenger выходят за рамки 0.1.0.

## Документация и примеры

Подробные руководства пока доступны на английском.

- [API клиента, инструменты, структурированный вывод и ошибки](docs/client.md)
- [Конфигурация Symfony и настройка HTTP-клиента](docs/symfony.md)
- [Архитектура и совместимость](docs/architecture.md)
- [Запуск тестов и проверка с LiteLLM Proxy](docs/testing.md)
- [Процедура выпуска](docs/releasing.md)
- [Готовые примеры](examples/README.md)
- [История изменений](CHANGELOG.md) · [Участие в разработке](CONTRIBUTING.md) · [Лицензия MIT](LICENSE)
