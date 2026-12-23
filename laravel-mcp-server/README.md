# An MCP server inside a Laravel app

A small shop (customers, orders, notes, refunds) that exposes its orders to AI
agents over MCP with `laravel/mcp`. Agents authenticate with Sanctum tokens, and
the token's abilities decide which tools they see.

| Tool | Ability | Notes |
| --- | --- | --- |
| `search-orders-tool` | any token | read only, structured output |
| `get-order-tool` | any token | read only, includes `refundable_cents` |
| `add-order-note-tool` | `orders:write` | signed with the token owner's name |
| `refund-order-tool` | `orders:refund` | destructive, needs an `idempotency_key` |

There is also one resource, the refund policy, in Markdown.

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan mcp:token support@example.com --abilities=orders:read
php artisan serve
```

Then point a client at `http://127.0.0.1:8000/mcp` with the header
`Authorization: Bearer <token>`. For example, Claude Code:

```bash
claude mcp add --transport http shop http://127.0.0.1:8000/mcp \
  --header "Authorization: Bearer <token>"
```

Or with curl:

```bash
curl -s http://127.0.0.1:8000/mcp \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```

## Tests

```bash
php artisan test
```

They cover the 401 without a token, the tool hidden from a read token, a refund
retried with the same key, and a refund larger than what is left.

## Deploy on Laravel Cloud

1. Create an application from this repository with root directory
   `laravel-mcp-server`.
2. Create a Postgres database in the same region and attach it. Cloud turns on
   `php artisan migrate --force` in the deploy commands.
3. Deploy, then run `php artisan db:seed --force` and
   `php artisan mcp:token support@example.com --abilities=orders:read` from the
   Commands tab.
4. Use `https://<your-app>.laravel.cloud/mcp` as the server URL.
