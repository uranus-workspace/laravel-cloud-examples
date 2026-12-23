<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Resource;

#[MimeType('text/markdown')]
#[Description('The shop refund policy. Read it before refunding an order.')]
class RefundPolicyResource extends Resource
{
    public function handle(Request $request): Response
    {
        return Response::text(<<<'MD'
            # Refund policy

            - Orders can be refunded within 30 days of `placed_at`.
            - Shipping is refunded only when the whole order is refunded.
            - Partial refunds need a reason a customer would recognize, such as "one mug arrived broken".
            - Never refund more than `refundable_cents` from get-order.
            MD);
    }
}
