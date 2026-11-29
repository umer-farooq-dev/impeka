@if(getWebConfig(name: 'size_recommendation_status'))
    @php($chartRows = array_pad(is_array($sizeChart ?? null) ? $sizeChart : [], 6, []))
    <div class="mt-4">
        <label class="form-label fw-semibold mb-1">{{ translate('Size chart for size recommendation') }}</label>
        <p class="fs-12 mb-2">{{ translate('Body measurements in cm for each size. Customers enter theirs on the product page to get a suggested size. Leave a size empty to skip it.') }}</p>
        <div class="table-responsive">
            <table class="table table-borderless table-sm mb-0">
                <thead>
                <tr class="fs-12">
                    <th>{{ translate('Size') }}</th>
                    <th>{{ translate('Bust min') }}</th><th>{{ translate('Bust max') }}</th>
                    <th>{{ translate('Waist min') }}</th><th>{{ translate('Waist max') }}</th>
                    <th>{{ translate('Hips min') }}</th><th>{{ translate('Hips max') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($chartRows as $index => $row)
                    <tr>
                        <td><input type="text" class="form-control form-control-sm min-w-60" name="size_chart[{{ $index }}][size]" maxlength="20" value="{{ $row['size'] ?? '' }}" aria-label="{{ translate('Size') }}"></td>
                        @foreach(['bust', 'waist', 'hips'] as $measurement)
                            @foreach(['min', 'max'] as $bound)
                                <td><input type="number" step="0.1" min="0" class="form-control form-control-sm min-w-60" name="size_chart[{{ $index }}][{{ $measurement }}_{{ $bound }}]" value="{{ $row[$measurement.'_'.$bound] ?? '' }}" aria-label="{{ translate(ucfirst($measurement)).' '.$bound }}"></td>
                            @endforeach
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
