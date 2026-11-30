{{-- Shared by both storefront themes: who owns this bag, shown after a genuine result. Uses Bootstrap utility classes only. --}}
@php($owner = $verification['owner'] ?? null)
@if($owner)
    <div class="border rounded p-3 mb-3">
        <div class="fw-bold mb-2">{{ translate('Ownership record') }}</div>
        @if($owner['is_sold'])
            <div class="d-flex flex-column gap-1 fs-14">
                @if($owner['name'])
                    <div>{{ translate('Registered owner') }}: <strong>{{ $owner['name'] }}</strong></div>
                @endif
                @if($owner['purchased_at'])
                    <div>{{ translate('Purchased on') }}: <strong>{{ \Illuminate\Support\Carbon::parse($owner['purchased_at'])->format('d M Y') }}</strong></div>
                @endif
                <div class="fs-12 opacity-75">{{ translate('This bag was bought from our store and is registered to its first owner. It cannot be sold again as new.') }}</div>
            </div>
        @else
            <div class="fs-14">{{ translate('This bag has not been sold yet. It is still in our stock.') }}</div>
        @endif
    </div>
@endif
