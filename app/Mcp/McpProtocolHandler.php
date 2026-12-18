<?php

namespace App\Mcp;

use Illuminate\Support\Facades\Log;

class McpProtocolHandler
{
    public const SUPPORTED_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];

    public const SERVER_NAME = 'journal-admin-mcp';

    public const SERVER_VERSION = '1.0.0';

    public function __construct(private AdminMcpService $service)
    {
    }

    /**
     * Handle a single JSON-RPC message. Returns null for notifications.
     */
    public function handle(mixed $request): ?array
    {
        if (!is_array($request) || !isset($request['method']) || !is_string($request['method'])) {
            return $this->error(null, -32600, 'Invalid Request');
        }

        $id = $request['id'] ?? null;
        $hasId = array_key_exists('id', $request);
        $method = $request['method'];
        $params = isset($request['params']) && is_array($request['params']) ? $request['params'] : [];

        if (!$hasId && str_starts_with($method, 'notifications/')) {
            return null;
        }

        switch ($method) {
            case 'initialize':
                $requested = $params['protocolVersion'] ?? null;
                $version = in_array($requested, self::SUPPORTED_VERSIONS, true) ? $requested : self::SUPPORTED_VERSIONS[0];

                return $this->result($id, [
                    'protocolVersion' => $version,
                    'capabilities' => [
                        'tools' => new \stdClass(),
                    ],
                    'serverInfo' => [
                        'name' => self::SERVER_NAME,
                        'version' => self::SERVER_VERSION,
                    ],
                    'instructions' => 'Admin tools for the journal management panel: issues/books, articles and authors, editorial teams, messages, guidelines, FAQs, popups, submissions, policies, about pages, general layout, contacts, article types, associates, users, Crossref DOI and cache rendering.',
                ]);

            case 'notifications/initialized':
            case 'notifications/cancelled':
                return null;

            case 'ping':
                return $hasId ? $this->result($id, new \stdClass()) : null;

            case 'tools/list':
                return $this->result($id, ['tools' => AdminToolDefinitions::all()]);

            case 'tools/call':
                $name = (string) ($params['name'] ?? '');
                $arguments = $params['arguments'] ?? [];
                if (!is_array($arguments)) {
                    $arguments = [];
                }

                try {
                    $result = $this->service->call($name, $arguments);
                    $result = is_array($result) ? $result : ['result' => $result];

                    return $this->result($id, [
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                            ],
                        ],
                        'structuredContent' => $result,
                        'isError' => false,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('MCP tool call failed', ['tool' => $name, 'error' => $e->getMessage()]);
                    return $this->result($id, [
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'Error: ' . $e->getMessage(),
                            ],
                        ],
                        'isError' => true,
                    ]);
                }

            default:
                return $hasId ? $this->error($id, -32601, 'Method not found: ' . $method) : null;
        }
    }

    private function result($id, mixed $result): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ];
    }

    private function error($id, int $code, string $message): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ];
    }
}
