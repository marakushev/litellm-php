"""Deterministic OpenAI-compatible upstream for testing the real LiteLLM Proxy.

No provider keys, paid API calls or external network access are required.
"""
import json
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer


class Handler(BaseHTTPRequestHandler):
    protocol_version = 'HTTP/1.1'

    def do_GET(self):
        self.send_json({'status': 'ok'})

    def do_POST(self):
        body = json.loads(self.rfile.read(int(self.headers['Content-Length'])))
        if self.headers.get('Authorization') != 'Bearer fixture-key':
            self.send_json({'error': {'message': 'Invalid fixture key'}}, 401)
            return
        if self.path == '/v1/embeddings':
            texts = body['input'] if isinstance(body['input'], list) else [body['input']]
            self.send_json({
                'object': 'list', 'model': body['model'],
                'data': [{'object': 'embedding', 'index': i, 'embedding': [0.1, 0.2, 0.3]} for i, _ in enumerate(texts)],
                'usage': {'prompt_tokens': len(texts), 'total_tokens': len(texts)},
            })
            return
        if self.path != '/v1/chat/completions':
            self.send_json({'error': {'message': 'Unknown endpoint'}}, 404)
            return
        base = {'id': 'chat-fixture', 'created': 1700000000, 'model': body['model']}
        if body.get('stream'):
            self.send_response(200)
            self.send_header('Content-Type', 'text/event-stream')
            self.send_header('Connection', 'close')
            self.end_headers()
            self.close_connection = True
            events = [
                {'choices': [{'index': 0, 'delta': {'role': 'assistant', 'content': 'Hello '}, 'finish_reason': None}]},
                {'choices': [{'index': 0, 'delta': {'content': '🌍'}, 'finish_reason': None}]},
                {'choices': [{'index': 0, 'delta': {}, 'finish_reason': 'stop'}]},
                {'choices': [], 'usage': {'prompt_tokens': 2, 'completion_tokens': 2, 'total_tokens': 4}},
            ]
            for event in events:
                value = dict(base, object='chat.completion.chunk', **event)
                data = ('data: ' + json.dumps(value, ensure_ascii=False) + '\n\n').encode()
                for offset in range(0, len(data), 11):
                    self.wfile.write(data[offset:offset + 11])
                    self.wfile.flush()
            self.wfile.write(b'data: [DONE]\n\n')
            self.wfile.flush()
            return
        message = {'role': 'assistant', 'content': 'Hello from fixture', 'tool_calls': None, 'refusal': None}
        finish = 'stop'
        if body.get('tools'):
            message.update(content=None, tool_calls=[{
                'id': 'call-fixture', 'type': 'function',
                'function': {'name': body['tools'][0]['function']['name'], 'arguments': '{"city":"Paris"}'},
            }])
            finish = 'tool_calls'
        elif body.get('response_format'):
            message['content'] = '{"name":"Ada"}'
        choices = [{'index': i, 'message': message, 'finish_reason': finish} for i in range(body.get('n', 1))]
        self.send_json(dict(base, object='chat.completion', choices=choices, usage={
            'prompt_tokens': 2, 'completion_tokens': 2, 'total_tokens': 4,
        }))

    def send_json(self, value, status=200):
        data = json.dumps(value, ensure_ascii=False).encode()
        self.send_response(status)
        self.send_header('Content-Type', 'application/json')
        self.send_header('Content-Length', str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def log_message(self, fmt, *args):
        pass


ThreadingHTTPServer(('0.0.0.0', 8080), Handler).serve_forever()
