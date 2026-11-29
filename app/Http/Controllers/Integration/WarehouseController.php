<?php

namespace App\Http\Controllers\Integration;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Integration\Concerns\ListsWithUpdatedSince;
use App\Models\Warehouse;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    use ListsWithUpdatedSince;

    /** GET /api/integration/v1/warehouses (F2) */
    public function index(Request $request)
    {
        ['since' => $since, 'per_page' => $perPage] = $this->listParams($request);

        $q = Warehouse::query()->orderBy('updated_at')->orderBy('warehouse_code');
        $this->applySince($q, $since);

        return IntegrationResponse::paginated($q->paginate($perPage), fn (Warehouse $w) => $w->toIntegrationArray());
    }
}
