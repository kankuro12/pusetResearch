<?php

namespace App\Http\Controllers;

use App\Mcp\McpProtocolHandler;
use App\Models\McpToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class McpController extends Controller
{
    public function __construct(private McpProtocolHandler $handler)
    {
    }

    public function handle(Request $request): JsonResponse|Response
    {
        $plainToken = $request->bearerToken() ?: $request->header('X-MCP-Token');
        $token = McpToken::findValidToken($plainToken);

        if ($token === null) {
            return response()->json(
                [
                    'jsonrpc' => '2.0',
                    'id' => null,
                    'error' => [
                        'code' => -32001,
                        'message' => 'Unauthorized: invalid or missing MCP token.',
                    ],
                ],
                401
            )->header('WWW-Authenticate', 'Bearer');
        }

        $token->forceFill(['last_used_at' => now()])->save();

        $payload = json_decode($request->getContent(), true);
        if (json_last_error() !== JSON_ERROR_NONE || $payload === null) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32700,
                    'message' => 'Parse error',
                ],
            ], 400);
        }

        $isBatch = is_array($payload) && array_is_list($payload) && $payload !== [];

        if ($isBatch) {
            $responses = [];
            foreach ($payload as $message) {
                $response = $this->handler->handle($message);
                if ($response !== null) {
                    $responses[] = $response;
                }
            }
            if ($responses === []) {
                return response()->noContent(202);
            }
            return response()->json($responses);
        }

        if (!is_array($payload) || (array_is_list($payload) && $payload !== [])) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32600,
                    'message' => 'Invalid Request',
                ],
            ], 400);
        }

        try {
            $response = $this->handler->handle($payload);
        } catch (\Throwable $e) {
            Log::error('MCP endpoint error', ['error' => $e->getMessage()]);
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $payload['id'] ?? null,
                'error' => [
                    'code' => -32603,
                    'message' => 'Internal error',
                ],
            ], 500);
        }

        if ($response === null) {
            return response()->noContent(202);
        }

        return response()->json($response);
    }
}
