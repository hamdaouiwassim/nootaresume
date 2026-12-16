@props(['currentTemplate' => 'classic-minimal'])

<div id="checkoutModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm p-4 overflow-y-auto flex items-center justify-center" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="paywallTitle">
    <div class="relative w-full max-w-4xl rounded-2xl bg-white p-6 md:p-8 shadow-2xl border border-gray-100 my-auto text-left" style="background: #ffffff; color: #111827; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
        
        <!-- Close Button -->
        <button 
            type="button" 
            onclick="closePaywallModal()" 
            class="absolute right-4 top-4 text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none cursor-pointer"
            style="position: absolute; right: 16px; top: 16px; font-size: 28px; line-height: 1; border: none; background: none; color: #9ca3af; cursor: pointer;"
            aria-label="Close"
        >
            &times;
        </button>

        <div class="text-center mb-8" style="text-align: center; margin-bottom: 28px;">
            <h2 id="paywallTitle" class="text-2xl md:text-3xl font-extrabold text-gray-900 tracking-tight" style="font-size: 26px; font-weight: 800; color: #0f172a; margin: 0 0 8px;">
                Your Resume is Ready to Download
            </h2>
            <p class="text-sm md:text-base text-gray-600 mt-2" style="font-size: 14px; color: #64748b; margin: 0;">
                No hidden subscriptions. Choose the pass that fits your career search.
            </p>
        </div>

        <!-- 2 Primary Offers (Sprint vs Lifetime) -->
        <div class="grid md:grid-cols-2 gap-6 items-stretch" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; align-items: stretch;">
            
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

            <!-- Lifetime Career Pass (Value Anchor) -->
            <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-gray-50/50 p-6 hover:border-gray-300 transition-all" style="display: flex; flex-direction: column; justify-content: space-between; border-radius: 14px; border: 1px solid #e2e8f0; background: #f8fafc; padding: 24px;">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider text-gray-600 bg-gray-200/60 px-2.5 py-1 rounded-md" style="display: inline-block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; background: #e2e8f0; padding: 4px 10px; border-radius: 6px;">
                        Perpetual Pass
                    </span>
                    <h3 class="text-xl font-bold text-gray-900 mt-3" style="font-size: 20px; font-weight: 700; color: #0f172a; margin: 12px 0 0;">Lifetime All-Access</h3>
                    <div class="mt-2 mb-4" style="margin: 8px 0 16px;">
                        <span class="text-4xl font-extrabold text-gray-900" style="font-size: 36px; font-weight: 800; color: #0f172a;">$29.00</span>
                        <span class="text-sm text-gray-500 font-medium ml-1" style="font-size: 14px; color: #64748b; font-weight: 500;">pay once forever</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-6" style="font-size: 12px; color: #64748b; margin: 0 0 20px;">Lifetime access for your entire career journey.</p>

                    <ul class="space-y-3 text-sm text-gray-700" style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px; font-size: 13.5px; color: #334155;">
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span>All current and future resume templates</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span>Unlimited PDF exports for life</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span><strong>150 AI Generation Credits</strong> included</span>
                        </li>
                        <li class="flex items-start gap-2" style="display: flex; gap: 8px; align-items: flex-start;">
                            <span class="text-emerald-600 font-bold" style="color: #059669; font-weight: 800;">✓</span>
                            <span>Hosted portfolio web link</span>
                        </li>
                    </ul>
                </div>

                <button
                    type="button"
                    onclick="openDodoCheckout('lifetime')"
                    class="mt-8 w-full py-3.5 px-4 rounded-lg font-semibold text-sm border border-gray-300 bg-white text-gray-800 hover:bg-gray-100 transition-all shadow-sm cursor-pointer"
                    style="margin-top: 28px; width: 100%; padding: 14px 18px; border-radius: 8px; border: 1px solid #cbd5e1; font-weight: 700; font-size: 14.5px; background: #ffffff; color: #1e293b; cursor: pointer; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);"
                >
                    Get Lifetime Pass — $29.00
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
        }
    }

    // Auto-open if session flash has open_paywall
    document.addEventListener("DOMContentLoaded", function () {
        @if(session('open_paywall'))
            openPaywallModal();
        @endif
    });
</script>

