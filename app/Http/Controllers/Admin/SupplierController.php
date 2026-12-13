<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupplierRequest;
use App\Models\Supplier;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        $suppliers = Supplier::query()
            ->withCount('products')
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = '%'.$request->string('search')->trim().'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $search)
                    ->orWhere('contact_name', 'like', $search)
                    ->orWhere('phone', 'like', $search)
                    ->orWhere('whatsapp', 'like', $search));
            })
            ->when($request->input('status') === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($request->input('status') === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('admin.suppliers.form', ['supplier' => new Supplier(['is_active' => true])]);
    }

    public function store(SupplierRequest $request, ActivityLogService $logs): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated());
        $logs->record('supplier.created', $supplier, 'Supplier created.', ['name' => $supplier->name]);

        return to_route('admin.suppliers.index')->with('success', __('admin.supplier_created'));
    }

    public function show(Supplier $supplier): View
    {
        $this->authorize('view', $supplier);

        $products = $supplier->products()
            ->with(['brand', 'category', 'productPrice', 'primaryImage'])
            ->orderBy('name')
            ->paginate(20);

        return view('admin.suppliers.show', [
            'supplier' => $supplier,
            'products' => $products,
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('admin.suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier, ActivityLogService $logs): RedirectResponse
    {
        $supplier->fill($request->validated())->save();
        $logs->record('supplier.updated', $supplier, 'Supplier updated.', ['name' => $supplier->name]);

        return to_route('admin.suppliers.index')->with('success', __('admin.supplier_updated'));
    }

    public function destroy(Supplier $supplier, ActivityLogService $logs): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        if ($supplier->products()->exists()) {
            return back()->with('error', __('admin.supplier_in_use'));
        }

        try {
            $supplier->delete();
        } catch (QueryException) {
            return back()->with('error', __('admin.supplier_in_use'));
        }

        $logs->record('supplier.deleted', $supplier, 'Supplier deleted.', ['name' => $supplier->name]);

        return to_route('admin.suppliers.index')->with('success', __('admin.supplier_deleted'));
    }
}
