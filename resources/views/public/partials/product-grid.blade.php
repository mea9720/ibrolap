<div class="product-grid">
    @foreach ($products as $product)
        @include('public.partials.product-card', ['product' => $product, 'offer' => $activeOffers->get($product->id)])
    @endforeach
</div>
