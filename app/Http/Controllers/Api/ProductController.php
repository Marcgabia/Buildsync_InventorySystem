<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = Product::query()->withSum('stocks as total_stock', 'quantity')->orderBy('sku');

        if ($search = $request->query('q')) {
            $q->where(fn ($w) => $w->where('sku', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
        }
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        return IntegrationResponse::ok($q->get()->map(fn (Product $p) => $p->toIntegrationArray() + [
            'total_stock' => (int) $p->total_stock,
        ]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $product = Product::create($data);

        return IntegrationResponse::ok($product->toIntegrationArray(), 'Product created', 201);
    }

    public function update(Request $request, string $sku)
    {
        $product = Product::where('sku', $sku)->firstOrFail();
        $product->update($this->validated($request, $product));

        return IntegrationResponse::ok($product->fresh()->toIntegrationArray(), 'Product updated');
    }

    /**
     * preferred_supplier_code is not editable: it comes from the supplier_products copy (PROC).
     * Stock is not editable either: it only changes through stock movements.
     */
    private function validated(Request $request, ?Product $product): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'reorder_quantity' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
        if (! $product) {
            $rules['sku'] = ['required', 'string', 'regex:/^SKU-\d{4,}$/', 'unique:products,sku'];
        }

        return $request->validate($rules);
    }
}
