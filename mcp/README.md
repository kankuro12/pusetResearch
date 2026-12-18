# Admin MCP Endpoint

Remote **Streamable HTTP MCP endpoint** for the admin panel.

- URL: `POST {APP_URL}/mcp`
- Auth: `Authorization: Bearer <token>` (token generated in admin panel)
- Content-Type: `application/json`

No local stdio script or admin session is used. The endpoint is reachable from anywhere the app is reachable; use HTTPS in production.

## Create / manage tokens

Admin panel: **System → MCP Tokens** (`/admin/mcp-tokens`).

1. Give the token a name and optional expiry.
2. Click **Generate Token**.
3. Copy the plaintext token immediately — it is shown **once only**.
4. The database stores only the Laravel-encrypted token (`mcp_tokens.token`); the plaintext cannot be recovered from the admin page.

You can revoke, re-activate, or delete tokens from the same page. Each request updates the token's `last_used_at`.

## Client configuration

Use the endpoint URL with a bearer token header. Example for clients that accept remote MCP servers:

```json
{
  "mcpServers": {
    "journal-admin": {
      "type": "http",
      "url": "https://your-domain.example/mcp",
      "headers": {
        "Authorization": "Bearer mcp_your_token_here"
      }
    }
  }
}
```

Local example: `http://localhost:6789/mcp`.

## Protocol

Supported JSON-RPC methods:

- `initialize` (protocol versions `2025-11-25`, `2025-06-18`, `2025-03-26`, `2024-11-05`)
- `notifications/initialized`
- `ping`
- `tools/list`
- `tools/call`

Notifications return HTTP `202` with an empty body. Requests return JSON-RPC responses. Missing/invalid bearer token returns HTTP `401`.

## Tools

| Tool | Actions |
|---|---|
| `dashboard` | stats + recent submissions |
| `books` | list, get, create, update, delete |
| `articles` | list, get, create, update, delete, authors_list, authors_add, authors_remove, authors_set |
| `authors` | list, get, create, update, delete |
| `teams` | list, get, create, update, delete |
| `team_members` | list, get, create, update, delete |
| `messages` | list, get, create, update, delete |
| `guidelines` | list, get, create, update, delete |
| `faqs` | list, get, create, update, delete |
| `popups` | list, get, create, update, delete, link_options |
| `submissions` | list, get, create, update_status, delete |
| `policies` | list, get, create, update, delete |
| `abouts` | list, get, create, update, delete |
| `general_layout` | get, update |
| `contacts` | get, update, list_individual, add_individual, update_individual, delete_individual |
| `article_types` | list, get, create, update, delete |
| `associates` | list, get, add, update, delete, get_title, update_title |
| `users` | list, get, create, verify, unverify, block, unblock, toggle_block, change_password |
| `crossref` | deposit, status |
| `cache` | rerender, clear_views |

## Smoke test

```bash
curl -s -X POST http://localhost:6789/mcp \
  -H "Authorization: Bearer mcp_your_token_here" \
  -H "Content-Type: application/json" \
  -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"curl","version":"1"}}}'
```
