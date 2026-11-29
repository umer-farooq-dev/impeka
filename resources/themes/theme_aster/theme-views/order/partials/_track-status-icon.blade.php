@switch($statusKey)
    @case('order_placed')
        <img width="20" class="svg" src="{{ theme_asset('assets/img/icons/track-shopping-list.svg') }}" alt="icon">
        @break

    @case('order_confirmed')
    @case('quality_check')
        <img width="20" class="svg" src="{{ theme_asset('assets/img/icons/track2.svg') }}" alt="icon">
        @break

    @case('preparing_for_shipment')
    @case('order_packed')
        <img width="20" class="svg" src="{{ theme_asset('assets/img/icons/track3.svg') }}" alt="icon">
        @break

    @case('order_is_on_the_way')
    @case('order_shipped')
        <img width="20" class="svg" src="{{ theme_asset('assets/img/icons/track4.svg') }}" alt="icon">
        @break

    @case('order_delivered')
        <img width="20" class="svg" src="{{ theme_asset('assets/img/icons/track8.svg') }}" alt="icon">
        @break
@endswitch
