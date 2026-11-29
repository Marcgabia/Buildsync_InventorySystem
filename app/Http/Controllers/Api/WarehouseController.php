<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index()
    {
        return IntegrationResponse::ok(
            Warehouse::orderBy('warehouse_code')->get()->map->toIntegrationArray()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warehouse_code' => ['required', 'string', 'regex:/^WH-\d{3,}$/', 'unique:warehouses,warehouse_code'],
        ] + $this->rules());

        $warehouse = DB::transaction(fn () => $this->save(new Warehouse, $data));

        return IntegrationResponse::ok($warehouse->toIntegrationArray(), 'Warehouse created', 201);
    }

    public function update(Request $request, string $code)
    {
        $warehouse = Warehouse::where('warehouse_code', $code)->firstOrFail();
        $data = $request->validate($this->rules());

        $warehouse = DB::transaction(fn () => $this->save($warehouse, $data));

        return IntegrationResponse::ok($warehouse->toIntegrationArray(), 'Warehouse updated');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'branch_code' => ['required', 'string', 'exists:branches,branch_code'],
            'is_default' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    /** Isa lang na default bawat branch: kapag ginawang default, tanggalin sa iba. */
    private function save(Warehouse $warehouse, array $data): Warehouse
    {
        if (! empty($data['is_default'])) {
            Warehouse::where('branch_code', $data['branch_code'])
                ->where('warehouse_code', '!=', $warehouse->warehouse_code ?? $data['warehouse_code'])
                ->update(['is_default' => false]);
        }
        $warehouse->fill($data)->save();

        return $warehouse->fresh();
    }
}
