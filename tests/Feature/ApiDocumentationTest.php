<?php

namespace Tests\Feature;

use App\Domains\Catalog\Presentation\Http\Requests\ProductIndexRequest;
use App\Domains\Inventory\Presentation\Http\Requests\InventoryIndexRequest;
use App\Domains\Order\Presentation\Http\Requests\AdminOrderIndexRequest;
use App\Domains\Order\Presentation\Http\Requests\OrderHistoryRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    private array $spec;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('l5-swagger:generate');
        $this->spec = json_decode(file_get_contents(storage_path('api-docs/api-docs.json')), true);
    }

    private function documentedOperations(): array
    {
        $operations = [];

        foreach ($this->spec['paths'] as $path => $methods) {
            foreach (array_keys($methods) as $method) {
                $operations[] = strtoupper($method) . ' ' . preg_replace('/\{[^}]+\}/', '{x}', $path);
            }
        }

        return $operations;
    }

    private function routedOperations(): array
    {
        $operations = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $operations[] = $method . ' ' . preg_replace('/\{[^}]+\}/', '{x}', '/' . $route->uri());
            }
        }

        return $operations;
    }

    private function queryParameters(string $path): array
    {
        return collect($this->spec['paths'][$path]['get']['parameters'] ?? [])
            ->where('in', 'query')
            ->pluck('name')
            ->all();
    }

    public function test_every_api_route_is_documented(): void
    {
        $this->assertSame([], array_values(array_diff($this->routedOperations(), $this->documentedOperations())));
    }

    public function test_every_documented_operation_has_a_route(): void
    {
        $this->assertSame([], array_values(array_diff($this->documentedOperations(), $this->routedOperations())));
    }

    public function test_product_list_documents_every_filter(): void
    {
        $filters = array_keys((new ProductIndexRequest())->rules());

        $this->assertEqualsCanonicalizing(array_merge($filters, ['page']), $this->queryParameters('/api/v1/products'));
    }

    public function test_admin_order_list_documents_every_filter(): void
    {
        $filters = array_keys((new AdminOrderIndexRequest())->rules());

        $this->assertEqualsCanonicalizing(array_merge($filters, ['page']), $this->queryParameters('/api/v1/admin/orders'));
    }

    public function test_order_history_documents_every_filter(): void
    {
        $filters = array_keys((new OrderHistoryRequest())->rules());

        $this->assertEqualsCanonicalizing(array_merge($filters, ['page']), $this->queryParameters('/api/v1/orders/history'));
    }

    public function test_inventory_list_documents_every_filter(): void
    {
        $filters = array_keys((new InventoryIndexRequest())->rules());

        $this->assertEqualsCanonicalizing(array_merge($filters, ['page']), $this->queryParameters('/api/v1/admin/inventories'));
    }

    public function test_admin_endpoints_declare_the_sanctum_security(): void
    {
        foreach ($this->spec['paths'] as $path => $methods) {
            if (! str_contains($path, '/admin/')) {
                continue;
            }

            foreach ($methods as $method => $operation) {
                $this->assertNotEmpty($operation['security'] ?? [], "{$method} {$path} has no security requirement");
            }
        }
    }

    public function test_product_creation_no_longer_documents_a_stock_field(): void
    {
        $body = $this->spec['paths']['/api/v1/admin/products']['post']['requestBody']['content']['application/json']['schema'];

        $this->assertArrayNotHasKey('stock', $body['properties']);
        $this->assertNotContains('stock', $body['required']);
    }
}
