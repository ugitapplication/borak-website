<section class="site-container py-8 md:py-12" data-block-uuid="{{ $block->uuid }}">
    @if (filled($config['heading'] ?? null))
        <h2 data-reveal="blur" class="font-serif text-display font-normal text-balance text-ink">{{ $config['heading'] }}</h2>
    @endif

    <form id="mortgage-{{ $block->uuid }}" class="mt-6 grid max-w-3xl gap-4 border border-line bg-surface-subtle p-4 sm:grid-cols-2 md:p-6" novalidate>
        <div>
            <label for="mortgage-price-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Property price</label>
            <input
                id="mortgage-price-{{ $block->uuid }}"
                name="property_price"
                type="number"
                min="0"
                step="any"
                inputmode="decimal"
                placeholder="Enter the property price"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
        </div>

        <div>
            <label for="mortgage-down-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Down payment</label>
            <input
                id="mortgage-down-{{ $block->uuid }}"
                name="down_payment"
                type="number"
                min="0"
                step="any"
                inputmode="decimal"
                placeholder="Enter the down payment"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
        </div>

        <div>
            <label for="mortgage-years-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Loan term (years)</label>
            <input
                id="mortgage-years-{{ $block->uuid }}"
                name="years"
                type="number"
                min="1"
                max="40"
                step="1"
                inputmode="numeric"
                placeholder="Enter the loan term in years"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
        </div>

        <div>
            <label for="mortgage-rate-{{ $block->uuid }}" class="block text-xs font-semibold tracking-[0.12em] text-muted uppercase">Annual interest rate (%) — your assumption</label>
            <input
                id="mortgage-rate-{{ $block->uuid }}"
                name="annual_rate"
                type="number"
                min="0"
                max="100"
                step="any"
                inputmode="decimal"
                placeholder="Enter the annual rate you assume"
                class="mt-1 w-full border border-line bg-surface px-3 py-2 text-sm text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
        </div>

        <div class="sm:col-span-2">
            <button
                type="submit"
                class="inline-flex items-center gap-2 border border-accent bg-accent px-5 py-2.5 text-sm font-medium text-surface transition-colors hover:bg-transparent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                Calculate monthly instalment
            </button>
        </div>

        <p id="mortgage-result-{{ $block->uuid }}" class="text-base leading-7 text-ink sm:col-span-2" aria-live="polite"></p>

        <p class="text-sm leading-6 text-muted sm:col-span-2">
            This is an estimate only. The interest rate is an assumption you enter — it is not a Borak rate or offer. Check the exact terms with your bank before deciding.
        </p>
    </form>

    <script>
        (function () {
            var form = document.getElementById('mortgage-{{ $block->uuid }}');
            var result = document.getElementById('mortgage-result-{{ $block->uuid }}');
            if (!form || !result) {
                return;
            }
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var price = parseFloat(document.getElementById('mortgage-price-{{ $block->uuid }}').value) || 0;
                var down = parseFloat(document.getElementById('mortgage-down-{{ $block->uuid }}').value) || 0;
                var years = parseFloat(document.getElementById('mortgage-years-{{ $block->uuid }}').value) || 0;
                var rate = parseFloat(document.getElementById('mortgage-rate-{{ $block->uuid }}').value) || 0;
                var principal = price - down;
                if (principal <= 0 || years <= 0) {
                    result.textContent = 'Enter a property price above the down payment and a loan term in years.';
                    return;
                }
                var months = years * 12;
                var monthlyRate = rate / 100 / 12;
                var monthly;
                if (monthlyRate === 0) {
                    monthly = principal / months;
                } else {
                    var factor = Math.pow(1 + monthlyRate, months);
                    monthly = principal * monthlyRate * factor / (factor - 1);
                }
                result.textContent = 'Estimated monthly instalment: ' + monthly.toLocaleString(undefined, { maximumFractionDigits: 2 });
            });
        })();
    </script>
</section>
