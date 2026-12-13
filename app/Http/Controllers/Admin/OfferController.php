<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OfferStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OfferRequest;
use App\Models\Offer;
use App\Models\Product;
use App\Services\OfferService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;

class OfferController extends Controller
{
    public function index(Request $request, OfferService $offers): View
    {
        $this->authorize('viewAny', Offer::class);
        $validated = $request->validate(['status' => ['nullable', 'in:active,scheduled,expired,cancelled']]);
        $status = $validated['status'] ?? null;
        $now = CarbonImmutable::now('UTC');

        $query = Offer::query()->with(['product.brand', 'product.suppliers', 'createdBy']);

        if ($status === 'active') {
            $query = $offers->currentlyActiveOffersQuery()->with(['product.brand', 'product.suppliers', 'createdBy']);
        } elseif ($status === 'scheduled') {
            $query->where('status', '!=', OfferStatus::Cancelled->value)
                ->where('starts_at', '>', $now)
                ->where('expires_at', '>', $now);
        } elseif ($status === 'expired') {
            $query->where('status', '!=', OfferStatus::Cancelled->value)->where('expires_at', '<=', $now);
        } elseif ($status === 'cancelled') {
            $query->where('status', OfferStatus::Cancelled->value);
        }

        $offersList = $query->orderByDesc('starts_at')->paginate(20)->withQueryString();

        return view('admin.offers.index', ['offers' => $offersList, 'status' => $status]);
    }

    public function create(): View
    {
        $this->authorize('create', Offer::class);

        return view('admin.offers.create', [
            'products' => Product::query()
                ->with(['productPrice', 'suppliers'])
                ->whereHas('productPrice')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(OfferRequest $request, OfferService $offers): RedirectResponse
    {
        $data = $request->validated();
        $product = Product::query()->with(['productPrice', 'suppliers'])->findOrFail($data['product_id']);

        if ($product->productPrice === null) {
            throw ValidationException::withMessages(['product_id' => __('admin.product_price_required')]);
        }

        $startsAt = isset($data['starts_at']) && $data['starts_at'] !== ''
            ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['starts_at'], 'Asia/Riyadh')->utc()
            : null;

        try {
            $offers->create(
                $product,
                $data['offer_price'],
                $startsAt,
                (int) ($data['duration_hours'] ?? 72),
                $request->user(),
            );
        } catch (DomainException) {
            throw ValidationException::withMessages(['product_id' => __('admin.offer_overlap')]);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['offer_price' => __('admin.offer_invalid')]);
        } catch (LogicException) {
            throw ValidationException::withMessages(['product_id' => __('admin.product_price_required')]);
        }

        $redirect = to_route('admin.offers.index')->with('success', __('admin.offer_created'));

        $minCost = $product->lowestSupplierCost();
        $maxCost = $product->highestSupplierCost();
        if ($minCost !== null) {
            $bestMargin = Money::calculateMargin($data['offer_price'], $minCost);
            if ($bestMargin['status'] === 'loss') {
                $redirect->with('warning', __('admin.offer_margin_loss_warning'));
            } elseif ($maxCost !== null && $maxCost > $minCost && Money::calculateMargin($data['offer_price'], $maxCost)['status'] === 'loss') {
                $redirect->with('warning', __('admin.offer_margin_partial_loss_warning'));
            } elseif ($bestMargin['status'] === 'break_even') {
                $redirect->with('warning', __('admin.offer_margin_break_even_warning'));
            } elseif ($bestMargin['status'] === 'low') {
                $redirect->with('warning', __('admin.offer_margin_low_warning'));
            }
        }

        return $redirect;
    }

    public function cancel(Offer $offer, OfferService $offers): RedirectResponse
    {
        $this->authorize('cancel', $offer);

        try {
            $offers->cancel($offer, request()->user());
        } catch (DomainException) {
            return back()->withErrors(['offer' => __('admin.offer_cannot_cancel')]);
        }

        return to_route('admin.offers.index')->with('success', __('admin.offer_cancelled'));
    }
}
