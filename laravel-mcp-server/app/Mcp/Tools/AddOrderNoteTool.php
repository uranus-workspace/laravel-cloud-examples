<?php

namespace App\Mcp\Tools;

use App\Models\Order;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('add-order-note')]
#[Title('Add a note to an order')]
#[Description('Adds an internal note to an order. The note is signed with the name of the person who owns the token.')]
class AddOrderNoteTool extends Tool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->tokenCan('orders:write') ?? false;
    }

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'number' => ['required', 'string'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $order = Order::firstWhere('number', $validated['number']);

        if (! $order) {
            return Response::error("No order {$validated['number']}.");
        }

        $order->notes()->create(['user_id' => $request->user()->id, 'body' => $validated['body']]);

        return Response::text("Note added to {$order->number}.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->string()->required(),
            'body' => $schema->string()->description('The note, in plain text.')->required(),
        ];
    }
}
