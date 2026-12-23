<?php

namespace App\Mcp\Tools;

use App\Models\Order;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Name('search-orders')]
#[Title('Search orders')]
#[Description('Finds orders by customer name or email, or by status. Returns at most 10, newest first. Use get-order for the details of one order.')]
class SearchOrdersTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'customer' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:paid,shipped,delivered,refunded'],
        ], [
            'status.in' => 'Status must be one of: paid, shipped, delivered, refunded.',
        ]);

        $orders = Order::with('customer')
            ->when($validated['customer'] ?? null, fn ($query, $customer) => $query->whereHas(
                'customer',
                fn ($query) => $query->where('name', 'like', "%{$customer}%")->orWhere('email', 'like', "%{$customer}%"),
            ))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('placed_at')
            ->limit(10)
            ->get();

        return Response::structured(['orders' => $orders->map->summary()->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'customer' => $schema->string()->description('Part of the customer name or email.'),
            'status' => $schema->string()->enum(['paid', 'shipped', 'delivered', 'refunded']),
        ];
    }
}
