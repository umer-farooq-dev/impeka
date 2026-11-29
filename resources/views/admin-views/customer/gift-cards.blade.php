@extends('layouts.admin.app')

@section('title', translate('Gift Cards'))

@section('content')
    @php($statusClasses = ['active' => 'success', 'redeemed' => 'info', 'disabled' => 'secondary'])
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Gift Cards') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Create single-use gift card codes to sell or give away. When a customer redeems a code, its value is added to their wallet.') }}</p>
            @unless($walletEnabled)
                <div class="alert alert-warning mt-2 mb-0 fs-12">{{ translate('The customer wallet is turned off, so codes cannot be redeemed until you turn it on.') }}</div>
            @endunless
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h3 class="mb-3">{{ translate('Create Gift Cards') }}</h3>
                <form action="{{ route('admin.people.customer.gift-cards.generate') }}" method="post" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="gift-card-amount">{{ translate('Value') }} ({{ getCurrencySymbol(currencyCode: getCurrencyCode()) }})</label>
                        <input type="number" step="any" min="0" class="form-control" name="amount" id="gift-card-amount" required>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label" for="gift-card-quantity">{{ translate('Quantity') }}</label>
                        <input type="number" min="1" max="{{ $maxQuantity }}" class="form-control" name="quantity" id="gift-card-quantity" value="1" required>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label" for="gift-card-expiry">{{ translate('Expires on') }}</label>
                        <input type="date" class="form-control" name="expires_at" id="gift-card-expiry" min="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="gift-card-note">{{ translate('Note') }}</label>
                        <input type="text" class="form-control" name="note" id="gift-card-note" maxlength="255" placeholder="{{ translate('Ex: Holiday 2026 batch') }}">
                    </div>
                    <div class="col-lg-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fi fi-sr-plus"></i> {{ translate('Create') }}</button>
                    </div>
                </form>
                @if($newCodes)
                    <label class="form-label mt-3" for="new-gift-card-codes">{{ translate('New codes (copy them now to share)') }}</label>
                    <textarea id="new-gift-card-codes" class="form-control" rows="{{ min(8, count($newCodes)) }}" readonly>{{ implode("\n", $newCodes) }}</textarea>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                    <h3 class="mb-0 d-flex align-items-center gap-2">
                        {{ translate('Gift Card List') }}
                        <span class="badge text-dark bg-body-secondary fw-semibold rounded-45">{{ $giftCards->total() }}</span>
                    </h3>
                    <form action="{{ route('admin.people.customer.gift-cards.index') }}" method="get" class="d-flex gap-2 flex-wrap">
                        <div class="min-w-150">
                            <select name="status" class="custom-select">
                                <option value="">{{ translate('All Status') }}</option>
                                @foreach($statuses as $statusOption)
                                    <option value="{{ $statusOption }}" {{ $status === $statusOption ? 'selected' : '' }}>{{ translate(ucfirst($statusOption)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="input-group max-w-300">
                            <input type="search" name="searchValue" class="form-control" placeholder="{{ translate('Search by code or note') }}" value="{{ $searchValue }}">
                            <div class="input-group-append search-submit"><button type="submit"><i class="fi fi-rr-search"></i></button></div>
                        </div>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-borderless align-middle">
                        <thead>
                        <tr>
                            <th>{{ translate('Code') }}</th>
                            <th>{{ translate('Value') }}</th>
                            <th>{{ translate('Expires on') }}</th>
                            <th>{{ translate('Status') }}</th>
                            <th>{{ translate('Redeemed by') }}</th>
                            <th>{{ translate('Note') }}</th>
                            <th class="text-center">{{ translate('Action') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($giftCards as $card)
                            <tr>
                                <td><code class="user-select-all">{{ $card->code }}</code></td>
                                <td>{{ setCurrencySymbol(amount: usdToDefaultCurrency(amount: $card->amount), currencyCode: getCurrencyCode()) }}</td>
                                <td>{{ $card->expires_at?->format('d M Y') ?? '-' }}</td>
                                <td><span class="badge text-bg-{{ $statusClasses[$card->status] ?? 'secondary' }} badge-{{ $statusClasses[$card->status] ?? 'secondary' }}">{{ translate(ucfirst($card->status)) }}</span></td>
                                <td>
                                    @if($card->redeemedBy)
                                        {{ trim($card->redeemedBy->f_name.' '.$card->redeemedBy->l_name) }}
                                        <div class="fs-12 text-muted">{{ $card->redeemed_at?->format('d M Y, h:i A') }}</div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="fs-12">{{ $card->note ?? '-' }}</td>
                                <td class="text-center">
                                    @if($card->status === 'active')
                                        <form action="{{ route('admin.people.customer.gift-cards.disable') }}" method="post">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $card->id }}">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">{{ translate('Disable') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-lg-end mt-3">{{ $giftCards->links() }}</div>
                @if(count($giftCards) === 0)
                    @include('layouts.admin.partials._empty-state-svg', ['text' => 'no_data_found'], ['image' => 'default'])
                @endif
            </div>
        </div>
    </div>
@endsection
