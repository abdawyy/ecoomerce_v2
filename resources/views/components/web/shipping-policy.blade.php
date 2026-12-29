@php
    $shippingSections = $branding->shippingPolicySections();
@endphp

@if ($shippingSections !== [])
    <section {{ $attributes->merge(['class' => 'return-policy shipping-policy']) }} id="shipping">
        <h2 class="return-policy-title">{{ $branding->shippingPolicyTitle() }}</h2>
        @foreach ($shippingSections as $section)
            <div class="shipping-policy-section">
                @if ($section['heading'])
                    <h3 class="shipping-policy-heading">{{ $section['heading'] }}</h3>
                @endif
                @foreach ($section['paragraphs'] as $paragraph)
                    <p class="shipping-policy-text">{{ $paragraph }}</p>
                @endforeach
            </div>
        @endforeach
    </section>
@endif
