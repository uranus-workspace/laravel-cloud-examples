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
#[Name('get-order')]
#[Title('Get an order')]
#[Description('Gets one order by its number (for example A-1004), with its notes, its refunds and how much can still be refunded.')]
class GetOrderTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $number = $request->validate(['number' => ['required', 'string']])['number'];

        $order = Order::with(['customer', 'notes.user', 'refunds.user'])->firstWhere('number', $number);

        if (! $order) {
            return Response::error("No order {$number}. Use search-orders to find the number.");
        }

        return Response::structured([
            ...$order->summary(),
            'customer_email' => $order->customer->email,
            'refundable_cents' => $order->refundableCents(),
            'notes' => $order->notes->map(fn ($note) => [
                'by' => $note->user->name,
                'body' => $note->body,
                'at' => $note->created_at->toIso8601ZuluString(),
            ])->all(),
            'refunds' => $order->refunds->map(fn ($refund) => [
                'by' => $refund->user->name,
                'amount_cents' => $refund->amount_cents,
                'reason' => $refund->reason,
                'at' => $refund->created_at->toIso8601ZuluString(),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->string()->description('The order number, such as A-1004.')->required(),
        ];
    }
}
