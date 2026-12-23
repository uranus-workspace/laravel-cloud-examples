<?php

use App\Mcp\Servers\ShopServer;
use Laravel\Mcp\Facades\Mcp;

// Every MCP request needs a Sanctum token. Its abilities decide which
// tools the client sees: orders:read, orders:write, orders:refund.
Mcp::web('/mcp', ShopServer::class)
    ->middleware(['auth:sanctum', 'throttle:120,1']);
