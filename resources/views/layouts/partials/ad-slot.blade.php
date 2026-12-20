@php
    $__slot = $slot ?? null;
    $__webAdsMode = setting('web_ads_mode', 'disabled');
    $__status = $__slot ? (string) setting('web_ad_' . $__slot . '_status', '0') : '0';
    $__code = $__slot ? (string) setting('web_ad_' . $__slot . '_code', '') : '';
    $__show = $__slot && $__webAdsMode !== 'disabled' && $__status === '1' && trim($__code) !== '';
@endphp
@if($__show)
<div class="ad-slot ad-slot-{{ $__slot }}" data-ad-slot="{{ $__slot }}" style="max-width: 1120px; margin: 16px auto; padding: 0 16px; display: flex; justify-content: center; overflow: hidden;">
    {!! $__code !!}
</div>
@endif
