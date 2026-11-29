@extends('layouts.admin.app')

@section('title', translate('Activity Log'))

@section('content')
    <div class="content container-fluid">
        <div class="mb-3">
            <h2 class="h1 mb-0 text-capitalize d-flex align-items-center gap-2">
                <img src="{{ dynamicAsset(path: 'public/assets/new/back-end/img/inhouse-product-list.png') }}" alt="">
                {{ translate('Activity Log') }}
            </h2>
            <p class="fs-12 mb-0 mt-1">{{ translate('Every change made by admin and staff in the panel, with sign-ins and sign-outs. Form contents such as passwords are never stored.') }}</p>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('admin.people.activity-log.settings') }}" method="post" class="d-flex align-items-end gap-3 flex-wrap">
                    @csrf
                    <div class="d-flex align-items-center gap-2">
                        <label class="switcher" for="activity-log-status">
                            <input class="switcher_input" type="checkbox" value="1" name="status" id="activity-log-status" {{ $settings['status'] ? 'checked' : '' }}>
                            <span class="switcher_control"></span>
                        </label>
                        <label class="form-label mb-0" for="activity-log-status">{{ translate('Record activity') }}</label>
                    </div>
                    <div>
                        <label class="form-label" for="activity-log-retention">{{ translate('Keep logs for (days)') }}</label>
                        <input type="number" class="form-control" name="retention_days" id="activity-log-retention" min="7" max="3650" value="{{ $settings['retention_days'] }}" required>
                    </div>
                    <button type="{{ getDemoModeFormButton(type: 'button') }}" class="btn btn-primary {{ getDemoModeFormButton(type: 'class') }}">
                        <i class="fi fi-sr-disk"></i> {{ translate('Save') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-column gap-20">
                    <div class="d-flex justify-content-between align-items-center gap-20 flex-wrap">
                        <h3 class="mb-0 d-flex align-items-center gap-2">
                            {{ translate('Log List') }}
                            <span class="badge text-dark bg-body-secondary fw-semibold rounded-45">{{ $logs->total() }}</span>
                        </h3>
                        <form action="{{ route('admin.people.activity-log.index') }}" method="get" class="d-flex align-items-end gap-2 flex-wrap">
                            <div class="min-w-150">
                                <select name="admin_id" class="custom-select">
                                    <option value="">{{ translate('All staff') }}</option>
                                    @foreach($staff as $staffId => $staffName)
                                        <option value="{{ $staffId }}" {{ $filters['admin_id'] == $staffId ? 'selected' : '' }}>{{ $staffName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="date" name="from" class="form-control w-auto" value="{{ $filters['from'] }}" aria-label="{{ translate('From') }}">
                            <input type="date" name="to" class="form-control w-auto" value="{{ $filters['to'] }}" aria-label="{{ translate('To') }}">
                            <div class="input-group max-w-300">
                                <input type="search" name="search" class="form-control" placeholder="{{ translate('Search by action or page') }}" value="{{ $filters['search'] }}">
                                <div class="input-group-append search-submit">
                                    <button type="submit"><i class="fi fi-rr-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-borderless align-middle">
                            <thead class="text-capitalize">
                            <tr>
                                <th>{{ translate('Date') }}</th>
                                <th>{{ translate('Staff') }}</th>
                                <th>{{ translate('Action') }}</th>
                                <th>{{ translate('Page') }}</th>
                                <th>{{ translate('Record') }}</th>
                                <th class="text-center">{{ translate('Result') }}</th>
                                <th>{{ translate('IP address') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($logs as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                                    <td>
                                        <div>{{ $log->admin?->name ?? translate('Unknown') }}</div>
                                        <div class="fs-12 text-muted">{{ $log->admin?->email }}</div>
                                    </td>
                                    <td><code>{{ $log->action }}</code></td>
                                    <td><div class="max-w-280 text-wrap fs-12">{{ $log->method }} {{ $log->path }}</div></td>
                                    <td class="fs-12">
                                        @foreach($log->subject ?? [] as $key => $value)
                                            <div>{{ $key }}: {{ $value }}</div>
                                        @endforeach
                                    </td>
                                    <td class="text-center">
                                        @if($log->status_code)
                                            @php($resultClass = $log->status_code < 400 ? 'success' : 'danger')
                                            <span class="badge text-bg-{{ $resultClass }} badge-{{ $resultClass }}">{{ $log->status_code }}</span>
                                        @endif
                                    </td>
                                    <td class="fs-12">{{ $log->ip_address }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="table-responsive mt-4">
                        <div class="px-4 d-flex justify-content-lg-end">
                            {{ $logs->links() }}
                        </div>
                    </div>
                    @if(count($logs) == 0)
                        @include('layouts.admin.partials._empty-state-svg', ['text' => 'no_data_found'], ['image' => 'default'])
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
