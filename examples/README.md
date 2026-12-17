# Runnable examples

From the repository root, install with `composer install`, then configure your existing LiteLLM Proxy:

```sh
export LITELLM_BASE_URI=http://localhost:4000/v1
export LITELLM_API_KEY=your-virtual-key
export LITELLM_MODEL=assistant
export LITELLM_EMBEDDING_MODEL=embeddings
php examples/chat.php 'What is dependency injection?'
php examples/stream.php 'Tell a short story'
php examples/embeddings.php 'A document'
php examples/models.php
```

The model values are aliases from your Proxy configuration. These examples make real inference requests and may incur provider costs. Tool calling, image input, structured outputs and Symfony injection examples are in `docs/client.md` and `docs/symfony.md`.
