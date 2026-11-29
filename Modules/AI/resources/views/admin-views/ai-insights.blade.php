@extends('layouts.admin.app')

@section('title', translate('AI Insights'))

@section('content')
    @php($money = fn ($usd) => setCurrencySymbol(amount: usdToDefaultCurrency(amount: (float) $usd), currencyCode: getCurrencyCode()))
    @php($change = function ($current, $previous) {
        if ((float) $previous == 0) { return null; }
        return round((($current - $previous) / $previous) * 100);
    })
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('AI Insights') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Figures come straight from your store data. The AI only writes summaries and drafts for you to review before using them.') }}</p>
            @unless($aiAvailable)
                <div class="alert alert-warning mt-2 mb-0 fs-12">{{ translate('No AI provider is set up yet, so the AI buttons are off. The figures below still work. Set one up under 3rd Party > AI Setting.') }}</div>
            @endunless
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                    <div>
                        <h3 class="mb-1">{{ translate('Business Summary') }}</h3>
                        <p class="fs-12 mb-0">{{ translate('Last :days days compared with the :days days before', ['days' => $periodDays]) }}</p>
                    </div>
                    <form action="{{ route('admin.ai-insights.summary') }}" method="post" class="d-flex gap-2 align-items-center">
                        @csrf
                        <select name="language" class="custom-select w-auto" aria-label="{{ translate('Language') }}">
                            @foreach($languages as $language)
                                <option value="{{ $language }}">{{ getLanguageName($language) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary" {{ $aiAvailable ? '' : 'disabled' }}>{{ translate('Write summary with AI') }}</button>
                    </form>
                </div>
                <div class="row g-3">
                    @foreach([
                        'orders' => translate('Orders'),
                        'delivered_orders' => translate('Delivered'),
                        'canceled_orders' => translate('Canceled'),
                        'revenue' => translate('Order value'),
                        'refund_requests' => translate('Refund requests'),
                        'exchange_requests' => translate('Exchange requests'),
                    ] as $metric => $label)
                        @php($delta = $change($summary['current'][$metric], $summary['previous'][$metric]))
                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="border rounded p-3 h-100">
                                <h4 class="mb-1">{{ $metric === 'revenue' ? $money($summary['current'][$metric]) : $summary['current'][$metric] }}</h4>
                                <p class="fs-12 mb-0">{{ $label }}</p>
                                @if($delta !== null)
                                    <span class="fs-12 {{ $delta >= 0 ? 'text-success' : 'text-danger' }}">{{ $delta >= 0 ? '+' : '' }}{{ $delta }}%</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @if(session('ai_summary'))
                    <div class="bg-section rounded p-3 mt-3">
                        <div class="fw-semibold mb-1">{{ translate('AI summary') }}</div>
                        <div class="fs-14" style="white-space: pre-line">{{ session('ai_summary') }}</div>
                    </div>
                @endif
                <h4 class="mt-4 mb-2">{{ translate('Best sellers') }}</h4>
                @if($summary['top_products']->isEmpty())
                    <p class="fs-12 text-muted mb-0">{{ translate('No sales in this period') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <thead><tr><th>{{ translate('Product') }}</th><th>{{ translate('Quantity') }}</th><th>{{ translate('Sales') }}</th></tr></thead>
                            <tbody>
                            @foreach($summary['top_products'] as $row)
                                <tr><td>{{ $row->name ?? translate('Product not found') }}</td><td>{{ (int) $row->quantity }}</td><td>{{ $money($row->revenue) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h3 class="mb-1">{{ translate('Inventory') }}</h3>
                <p class="fs-12 mb-3">{{ translate('Items at or below the re-order level, or likely to sell out within :days days at the current pace. Reorder suggestions are only advice; place purchase orders yourself.', ['days' => $periodDays]) }}</p>
                @if($inventory->isEmpty())
                    <p class="fs-12 text-muted mb-0">{{ translate('Stock looks healthy') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless mb-0">
                            <thead><tr><th>{{ translate('Product') }}</th><th>{{ translate('In stock') }}</th><th>{{ translate('Sold in :days days', ['days' => $periodDays]) }}</th><th>{{ translate('Days of stock left') }}</th><th>{{ translate('Suggested reorder') }}</th></tr></thead>
                            <tbody>
                            @foreach($inventory as $row)
                                <tr>
                                    <td><a href="{{ route('admin.retail.products.update', ['id' => $row['id']]) }}" class="text-dark">{{ $row['name'] }}</a></td>
                                    <td>{{ $row['stock'] }}</td>
                                    <td>{{ $row['sold_30_days'] }}</td>
                                    <td>{{ $row['days_of_cover'] ?? '-' }}</td>
                                    <td>{{ $row['suggested_reorder'] ?: '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h3 class="mb-1">{{ translate('Marketing Drafts') }}</h3>
                <p class="fs-12 mb-3">{{ translate('The AI writes a draft from the product details. Read and edit it before you publish; nothing is posted automatically.') }}</p>
                <form action="{{ route('admin.ai-insights.marketing') }}" method="post" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label" for="marketing-product">{{ translate('Product') }}</label>
                        <select name="product_id" id="marketing-product" class="custom-select" required>
                            @foreach($products as $productId => $productName)
                                <option value="{{ $productId }}" {{ old('product_id') == $productId ? 'selected' : '' }}>{{ $productName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="marketing-channel">{{ translate('Channel') }}</label>
                        <select name="channel" id="marketing-channel" class="custom-select">
                            @foreach($channels as $channel)
                                <option value="{{ $channel }}" {{ old('channel') === $channel ? 'selected' : '' }}>{{ translate(ucfirst($channel)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="marketing-tone">{{ translate('Tone') }}</label>
                        <select name="tone" id="marketing-tone" class="custom-select">
                            @foreach($tones as $tone)
                                <option value="{{ $tone }}" {{ old('tone') === $tone ? 'selected' : '' }}>{{ translate(ucfirst($tone)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="marketing-language">{{ translate('Language') }}</label>
                        <select name="language" id="marketing-language" class="custom-select">
                            @foreach($languages as $language)
                                <option value="{{ $language }}" {{ old('language') === $language ? 'selected' : '' }}>{{ getLanguageName($language) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100" {{ $aiAvailable ? '' : 'disabled' }}>{{ translate('Write draft') }}</button>
                    </div>
                </form>
                @if(session('ai_marketing_draft'))
                    <label class="form-label mt-3" for="marketing-draft">{{ translate('Draft (edit before using)') }}</label>
                    <textarea id="marketing-draft" class="form-control" rows="8">{{ session('ai_marketing_draft') }}</textarea>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="mb-1">{{ translate('Shopping Assistant Activity') }}</h3>
                <p class="fs-12 mb-3">{{ translate('Customer conversations with the AI assistant in the last :days days and which tools it used', ['days' => $periodDays]) }}</p>
                <div class="row g-3 mb-3">
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><h4 class="mb-1">{{ $assistantUsage['sessions'] }}</h4><p class="fs-12 mb-0">{{ translate('Conversations') }}</p></div></div>
                    <div class="col-6 col-md-3"><div class="border rounded p-3"><h4 class="mb-1">{{ $assistantUsage['messages'] }}</h4><p class="fs-12 mb-0">{{ translate('Messages') }}</p></div></div>
                    <div class="col-12 col-md-6">
                        <div class="border rounded p-3 h-100">
                            <p class="fs-12 mb-1">{{ translate('Tools used') }}</p>
                            @forelse($assistantUsage['tools'] as $tool => $count)
                                <span class="badge text-dark bg-body-secondary me-1 mb-1">{{ $tool }}: {{ $count }}</span>
                            @empty
                                <span class="fs-12 text-muted">{{ translate('No tool calls yet') }}</span>
                            @endforelse
                        </div>
                    </div>
                </div>
                @if($assistantUsage['recent']->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-borderless mb-0">
                            <thead><tr><th>{{ translate('Started with') }}</th><th>{{ translate('Customer') }}</th><th>{{ translate('Language') }}</th><th>{{ translate('Last activity') }}</th></tr></thead>
                            <tbody>
                            @foreach($assistantUsage['recent'] as $session)
                                <tr>
                                    <td>{{ $session->title ?: '-' }}</td>
                                    <td>{{ $session->customer_id ? translate('Customer').' #'.$session->customer_id : translate('Guest') }}</td>
                                    <td>{{ strtoupper((string) $session->locale) }}</td>
                                    <td>{{ $session->last_activity_at }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
