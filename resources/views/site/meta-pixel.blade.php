{{-- Meta (Facebook / Instagram) Pixel – product site only. See App\Support\MetaPixel.
     Events: PageView · ViewContent (pricing seen) · Contact (WhatsApp, Facebook page) · OpenDemo (custom)
             · InitiateCheckout and Purchase (sent by the order form, see OrderForm). --}}
@if (\App\Support\Tenancy::hq() && ! \App\Support\Tenancy::current() && ($verify = setting('site.meta_domain_verify')))
<meta name="facebook-domain-verification" content="{{ $verify }}">
@endif
@if ($pixelId = \App\Support\MetaPixel::id())
<script>
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
    n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
    document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', @js($pixelId));
    fbq('track', 'PageView');

    (() => {
        const once = new Set();
        const track = (name, data = {}, id = null, custom = false) => {
            if (id) { if (once.has(id)) return; once.add(id); }
            fbq(custom ? 'trackCustom' : 'track', name, data, id ? { eventID: id } : {});
        };
        // From the order form (Livewire): $this->dispatch('meta-pixel', name: …, data: …, id: …)
        addEventListener('meta-pixel', (e) => track(e.detail.name, e.detail.data || {}, e.detail.id || null));
        // Links marked data-pixel="Contact" / data-pixel-custom="OpenDemo"
        document.addEventListener('click', (e) => {
            const a = e.target.closest('[data-pixel], [data-pixel-custom]');
            if (a) a.dataset.pixel ? track(a.dataset.pixel) : track(a.dataset.pixelCustom, {}, null, true);
        });
        // Someone who reads the prices is a warmer audience.
        document.addEventListener('DOMContentLoaded', () => {
            const pricing = document.getElementById('pricing');
            if (!pricing || !('IntersectionObserver' in window)) return;
            const io = new IntersectionObserver(([en]) => {
                if (en.isIntersecting) { track('ViewContent', { content_name: 'pricing', content_category: 'plans' }, 'view-pricing'); io.disconnect(); }
            }, { threshold: .35 });
            io.observe(pricing);
        });
    })();
</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ $pixelId }}&ev=PageView&noscript=1"></noscript>
@endif
