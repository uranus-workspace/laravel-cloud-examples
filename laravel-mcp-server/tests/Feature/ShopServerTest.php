<?php

namespace Tests\Feature;

use App\Mcp\Servers\ShopServer;
use App\Mcp\Tools\GetOrderTool;
use App\Mcp\Tools\RefundOrderTool;
use App\Mcp\Tools\SearchOrdersTool;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopServerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function support(array $abilities): User
    {
        return Sanctum::actingAs(User::firstWhere('email', 'support@example.com'), $abilities);
    }

    public function test_the_endpoint_needs_a_token(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertUnauthorized();
    }

    public function test_search_finds_orders_by_customer(): void
    {
        ShopServer::actingAs($this->support(['orders:read']))
            ->tool(SearchOrdersTool::class, ['customer' => 'ben@'])
            ->assertOk()
            ->assertStructuredContentCount(4, 'orders');
    }

    public function test_a_read_token_cannot_see_the_refund_tool(): void
    {
        ShopServer::actingAs($this->support(['orders:read']))
            ->tool(RefundOrderTool::class, [])
            ->assertNotRegistered();
    }

    public function test_a_refund_retried_with_the_same_key_is_made_once(): void
    {
        $server = ShopServer::actingAs($this->support(['orders:read', 'orders:refund']));
        $refund = ['number' => 'A-1004', 'amount_cents' => 1200, 'reason' => 'one mug arrived broken', 'idempotency_key' => 'retry-1'];

        $server->tool(RefundOrderTool::class, $refund)->assertOk()->assertSee('Refunded 1200 cents');
        $server->tool(RefundOrderTool::class, $refund)->assertOk()->assertSee('Nothing changed');

        $this->assertSame(1, Refund::count());
        $server->tool(GetOrderTool::class, ['number' => 'A-1004'])
            ->assertStructuredContentPath('refundable_cents', 4440 - 1200);
    }

    public function test_a_refund_cannot_be_larger_than_what_is_left(): void
    {
        ShopServer::actingAs($this->support(['orders:refund']))
            ->tool(RefundOrderTool::class, ['number' => 'A-1004', 'amount_cents' => 5000, 'reason' => 'all', 'idempotency_key' => 'big'])
            ->assertHasErrors(['Only 4440 cents of A-1004 can still be refunded.']);

        $this->assertSame(0, Refund::count());
    }
}
