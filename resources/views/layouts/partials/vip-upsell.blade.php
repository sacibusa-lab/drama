@php
    $__upsellUser = auth()->user();
    $__showUpsell = setting_bool('ad_free_upsell_enabled', true)
        && ads_visible_for_user($__upsellUser)
        && ! ($__upsellUser && method_exists($__upsellUser, 'isVip') && $__upsellUser->isVip());
    $__upsellCta = $__upsellUser ? url('/wallet') : url('/register');
@endphp
@if($__showUpsell)
<a href="{{ $__upsellCta }}" class="ad-free-upsell" style="display:flex; align-items:center; gap:12px; max-width:1120px; margin:16px auto 0; padding:12px 16px; border-radius:16px; background:linear-gradient(90deg, rgba(245,158,11,.14), rgba(225,29,72,.12)); border:1px solid rgba(245,158,11,.35); color:#f4f1ea; text-decoration:none;">
    <span style="display:grid; place-items:center; width:36px; height:36px; border-radius:10px; background:#f59e0b; color:#1c1917; flex-shrink:0;">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M3 18h18l-1.5-9-4.5 3.5L12 6l-3 6.5L4.5 9 3 18Z"/></svg>
    </span>
    <span style="flex:1; min-width:0; font-size:13px; line-height:1.4;">
        <strong style="display:block; font-size:13.5px; color:#fff;">{{ setting('ad_free_upsell_text', 'Go VIP — remove all ads and watch every episode uninterrupted.') }}</strong>
    </span>
    <span style="flex-shrink:0; padding:8px 16px; border-radius:999px; background:linear-gradient(135deg, var(--accent-primary, #e11d48), var(--primary-color-to, #f97316)); color:#fff; font-size:12px; font-weight:800; white-space:nowrap;">{{ setting('ad_free_upsell_button', 'Go VIP') }}</span>
</a>
@endif
