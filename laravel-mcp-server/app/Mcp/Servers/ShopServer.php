<?php

namespace App\Mcp\Servers;

use App\Mcp\Resources\RefundPolicyResource;
use App\Mcp\Tools\AddOrderNoteTool;
use App\Mcp\Tools\GetOrderTool;
use App\Mcp\Tools\RefundOrderTool;
use App\Mcp\Tools\SearchOrdersTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Shop')]
#[Version('1.0.0')]
#[Instructions('Orders of a small online shop. Amounts are integers in cents of the order currency. Search before you act, and read the refund policy before any refund.')]
class ShopServer extends Server
{
    protected array $tools = [
        SearchOrdersTool::class,
        GetOrderTool::class,
        AddOrderNoteTool::class,
        RefundOrderTool::class,
    ];

    protected array $resources = [
        RefundPolicyResource::class,
    ];
}
