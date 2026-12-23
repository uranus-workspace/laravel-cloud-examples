<?php

namespace App\Mcp\Tools;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsDestructive]
#[IsIdempotent]
#[Name('refund-order')]
#[Title('Refund an order')]
#[Description('Refunds part or all of an order. Read the refund-policy resource first. Send the same idempotency_key when you retry: a refund with a key that was already used is not made twice.')]
class RefundOrderTool extends Tool
{
    public function shouldRegister(Request $request): bool
    {
        return $request->user()?->tokenCan('orders:refund') ?? false;
    }

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'number' => ['required', 'string'],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ], [
            'idempotency_key.required' => 'Send an idempotency_key, such as a UUID, and reuse it if you retry this refund.',
        ]);

        $existing = Refund::firstWhere('idempotency_key', $validated['idempotency_key']);

        if ($existing) {
            return Response::text("Already refunded {$existing->amount_cents} cents with this key. Nothing changed.");
        }

        return DB::transaction(function () use ($validated, $request) {
            $order = Order::where('number', $validated['number'])->lockForUpdate()->first();

            if (! $order) {
                return Response::error("No order {$validated['number']}.");
            }

            $refundable = $order->refundableCents();

            if ($validated['amount_cents'] > $refundable) {
                return Response::error("Only {$refundable} cents of {$order->number} can still be refunded.");
            }

            $order->refunds()->create([
                'user_id' => $request->user()->id,
                'amount_cents' => $validated['amount_cents'],
                'reason' => $validated['reason'],
                'idempotency_key' => $validated['idempotency_key'],
            ]);

            if ($validated['amount_cents'] === $refundable) {
                $order->update(['status' => 'refunded']);
            }

            return Response::text("Refunded {$validated['amount_cents']} cents of {$order->number}.");
        });
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->string()->required(),
            'amount_cents' => $schema->integer()->description('Amount in cents of the order currency.')->required(),
            'reason' => $schema->string()->required(),
            'idempotency_key' => $schema->string()->description('A UUID you create for this refund and reuse on retries.')->required(),
        ];
    }
}
