@props(['currentTemplate' => 'classic-minimal'])

<div id="checkoutModal" onclick="if (event.target === this) closePaywallModal()" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); padding: 16px; overflow-y: auto; align-items: center; justify-content: center;" role="dialog" aria-modal="true" aria-labelledby="paywallTitle">
    <div style="position: relative; width: 100%; max-width: 820px; margin: auto; padding: 28px 22px; background: #ffffff; color: #111827; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); text-align: left;">
        
        <!-- Close Button -->
        <button 
            type="button" 
            onclick="closePaywallModal()" 
            style="position: absolute; right: 14px; top: 14px; width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; line-height: 1; border: none; background: #f1f5f9; color: #475569; cursor: pointer;"
            aria-label="Close"
        >
            &times;
        </button>

        <div style="text-align: center; margin-bottom: 24px; padding-right: 24px; padding-left: 24px;">
            <h2 id="paywallTitle" style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 8px; line-height: 1.25;">
                Your Resume is Ready to Download
            </h2>
            <p style="font-size: 14px; color: #64748b; margin: 0;">
                No hidden subscriptions. Choose the pass that fits your career search.
            </p>
        </div>

        <!-- 2 Primary Offers (Sprint vs Annual) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 20px; align-items: stretch;">
            
            <!-- 14-Day Career Sprint (Hero) -->
            <div class="relative flex flex-col justify-between rounded-xl border-2 border-indigo-600 bg-white p-6 shadow-lg shadow-indigo-100" style="position: relative; display: flex; flex-direction: column; justify-content: space-between; border-radius: 14px; border: 2px solid #4f46e5; background: #ffffff; padding: 24px; box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.15);">
                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-indigo-600 text-white text-xs font-bold tracking-wide uppercase px-3 py-1 rounded-full shadow-sm" style="position: absolute; top: -14px; left: 50%; transform: translateX(-50%); background: #4f46e5; color: #ffffff; font-size: 11px; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; padding: 4px 12px; border-radius: 9999px;">
                    ★ Most Popular
                </div>

                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-md" style="display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #4338ca; background: #eef2ff; padding: 4px 10px; border-radius: 6px;">
                        Active Job Hunt
                    </span>
                    <h3 class="text-xl font-bold text-gray-900 mt-3" style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 12px 0 0;">14-Day Career Sprint</h3>
                    <div class="mt-2 mb-4" style="margin: 8px 0 16px;">
                        <span class="text-4xl font-extrabold text-gray-900" style="font-size: 36px; font-weight: 800; color: #0f172a;">$6.99</span>
                        <span class="text-sm text-gray-500 font-medium ml-1" style="font-size: 14px; color: #64748b; font-weight: 500;">14-day flat access</span>
                    </div>
                    <p class="text-xs text-indigo-700 font-medium mb-6" style="font-size: 12px; color: #4338ca; font-weight: 600; margin: 0 0 20px;">Never auto-renews. Zero surprise charges.</p>

                    <ul class="space-y-3 text-sm text-gray-700" style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; font-size: 13.5px; color: #334155;">
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-indigo-600 font-bold" style="color: #4f46e5; font-weight: 800;">✓</span>
                            <span><strong>All 25+ templates</strong> fully unlocked</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-indigo-600 font-bold" style="color: #4f46e5; font-weight: 800;">✓</span>
                            <span><strong>Unlimited PDF exports</strong> for tailoring</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-indigo-600 font-bold" style="color: #4f46e5; font-weight: 800;">✓</span>
                            <span><strong>50 AI Bullet Enhancers</strong> (metrics &amp; impact)</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-indigo-600 font-bold" style="color: #4f46e5; font-weight: 800;">✓</span>
                            <span>Full ATS Match Scanner &amp; Keyword Reveal</span>
                        </li>
                    </ul>
                </div>

                <button
                    type="button"
                    onclick="openDodoCheckout('sprint')"
                    class="mt-8 w-full py-3.5 px-4 rounded-lg font-semibold text-sm bg-indigo-600 text-white hover:bg-indigo-700 active:scale-[0.99] transition-all shadow-md shadow-indigo-200 cursor-pointer"
                    style="margin-top: 28px; width: 100%; padding: 14px 18px; border-radius: 8px; border: none; font-weight: 700; font-size: 14.5px; background: #4f46e5; color: #ffffff; cursor: pointer; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4);"
                >
                    Start 14-Day Sprint — $6.99
                </button>
            </div>

            <!-- Annual Career Pass (Value Anchor) -->
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-gray-50/50 p-6 hover:border-gray-300 transition-all" style="display: flex; flex-direction: column; justify-content: space-between; border-radius: 14px; border: 1px solid #e2e8f0; background: #f8fafc; padding: 24px;">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider text-gray-600 bg-gray-200/60 px-2.5 py-1 rounded-md" style="display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; background: #e2e8f0; padding: 4px 10px; border-radius: 6px;">
                        1-Year Pass
                    </span>
                    <h3 class="text-xl font-bold text-gray-900 mt-3" style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 12px 0 0;">Annual All-Access</h3>
                    <div class="mt-2 mb-4" style="margin: 8px 0 16px;">
                        <span class="text-4xl font-extrabold text-gray-900" style="font-size: 36px; font-weight: 800; color: #0f172a;">$29.00</span>
                        <span class="text-sm text-gray-500 font-medium ml-1" style="font-size: 14px; color: #64748b; font-weight: 500;">for 1 full year</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-6" style="font-size: 12px; color: #64748b; margin: 0 0 20px;">One-time payment. Never auto-renews.</p>

                    <ul class="space-y-3 text-sm text-gray-700" style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; font-size: 13.5px; color: #334155;">
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span>All current and future resume templates</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span>Unlimited PDF exports for 12 months</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span><strong>150 AI Generation Credits</strong> included</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span>Full ATS Match Scanner &amp; Keyword Reveal</span>
                        </li>
                    </ul>
                </div>

                <button
                    type="button"
                    onclick="openDodoCheckout('annual')"
                    class="mt-8 w-full py-3.5 px-4 rounded-lg font-semibold text-sm border border-gray-300 bg-white text-gray-800 hover:bg-gray-100 transition-all shadow-sm cursor-pointer"
                    style="margin-top: 28px; width: 100%; padding: 14px 18px; border-radius: 8px; border: 1px solid #cbd5e1; font-weight: 700; font-size: 14.5px; background: #ffffff; color: #1e293b; cursor: pointer; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);"
                >
                    Get Annual Pass — $29.00
                </button>
            </div>

        </div>

        <!-- Single Template Downsell Link -->
        <div class="mt-6 text-center" style="margin-top: 24px; text-align: center;">
            <button 
                type="button"
                onclick="openDodoCheckout('single', window.__currentPaywallTemplate || '{{ $currentTemplate }}')"
                class="text-xs text-gray-500 hover:text-gray-800 underline transition-colors cursor-pointer"
                style="font-size: 12.5px; color: #64748b; background: none; border: none; text-decoration: underline; cursor: pointer;"
            >
                In a hurry today? Unlock only this single template for $2.99 &rarr;
            </button>
        </div>

        <!-- Trust Badges -->
        <div class="mt-6 pt-4 border-t border-gray-100 flex flex-wrap items-center justify-center gap-6 text-xs text-gray-500" style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #f1f5f9; display: flex; flex-wrap: wrap; justify-content: center; gap: 20px; font-size: 12px; color: #64748b;">
            <span>🔒 256-Bit SSL Encrypted Checkout</span>
            <span>✓ No Hidden Auto-Renewals</span>
            <span>⚡ Instant PDF Download</span>
        </div>
    </div>
</div>

<script>
    function openPaywallModal(templateSlug = null) {
        const modal = document.getElementById('checkoutModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.style.display = 'flex';
            document.documentElement.style.overflow = 'hidden';
            if (templateSlug) {
                // If caller provided template slug dynamically, pass it
                window.__currentPaywallTemplate = templateSlug;
            }
        }
    }

    function closePaywallModal() {
        const modal = document.getElementById('checkoutModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.style.display = 'none';
            document.documentElement.style.overflow = '';
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('checkoutModal');
            if (modal && modal.style.display === 'flex') {
                closePaywallModal();
            }
        }
    });

    // Auto-open if session flash has open_paywall
    document.addEventListener("DOMContentLoaded", function () {
        @if(session('open_paywall'))
            openPaywallModal();
        @endif
    });
</script>

