<?php

namespace App\Http\Controllers\Integration;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Integration\Concerns\ListsWithUpdatedSince;
use App\Models\Product;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ListsWithUpdatedSince;

    /** GET /api/integration/v1/products?updated_since=&per_page= (F2) */
    public function index(Request $request)
    {
        ['since' => $since, 'per_page' => $perPage] = $this->listParams($request);

        $q = Product::query()->orderBy('updated_at')->orderBy('sku');
        $this->applySince($q, $since);

        return IntegrationResponse::paginated($q->paginate($perPage), fn (Product $p) => $p->toIntegrationArray());
    }
}
