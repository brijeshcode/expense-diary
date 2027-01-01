{{-- The real dashboard as live HTML: ring, spend trend, latest transactions. Amounts are sample data. --}}
@php
    $r = fn (int $rupees) => \App\Support\Money::whole($rupees * 100);
    $bars = [['Jul', 58], ['Aug', 64], ['Sep', 70], ['Oct', 60], ['Nov', 76], ['Dec', 69], ['Jan', 92]];
    $new = [
        [3, 'graduation-cap', '#ffc800', 'School fees', 'Education', 18500],
        [2, 'lpg-cylinder', '#e2e02a', 'Gas cylinder', 'Gas Cylinder', 903],
        [1, 'shopping-cart', '#7cb342', 'Weekly vegetables', 'Grocery', 1240],
    ];
    $old = [
        ['zap', '#e0662a', 'Electricity bill', 'Bills/Utilities', 2180],
        ['coffee', '#c0604a', 'Coffee with Neha', 'Coffee', 240],
        ['bus', '#4a90e2', 'Metro card top-up', 'Bus Fare', 500],
        ['dumbbell', '#2dcca7', 'Gym fee', 'Gym', 1500],
        ['library-big', '#d4c84a', 'Two paperbacks', 'Books', 499],
        ['utensils-crossed', '#4caf50', 'Dinner out', 'Dining', 1120],
    ];
@endphp
<div class="ui wx wx-win">
    <div class="wx-win__bar"><span class="wx-dots"><i></i><i></i><i></i></span><span>{{ config('app.name') }} · My Money</span></div>
    <div class="wx-win__body">
        <div class="wx-tiles">
            <div class="wx-tile">
                <div class="wx-ring">
                    <div class="wx-ring__svg">
                        <svg viewBox="0 0 120 120" aria-hidden="true">
                            <circle class="wx-ring__track" cx="60" cy="60" r="50" fill="none" stroke-width="12" />
                            <circle class="wx-ring__arc" data-ringarc cx="60" cy="60" r="50" fill="none" stroke-width="12" stroke-linecap="round" pathLength="10000" stroke-dasharray="9170 10000" style="stroke: var(--wx-warn)" />
                        </svg>
                        <div class="wx-ring__c"><b class="wx-pct" data-pct></b><span class="wx-mute">used</span></div>
                    </div>
                    <div class="wx-ring__meta">
                        <p class="wx-mute">Left to spend</p>
                        <p class="wx-stack"><b data-left="0">{{ $r(27240) }}</b><b data-left="1">{{ $r(26000) }}</b><b data-left="2">{{ $r(25097) }}</b><b data-left="3">{{ $r(6597) }}</b></p>
                        <p class="wx-mute">of {{ $r(80000) }}</p>
                        <p><span class="wx-chip wx-chip--warn" data-chip-warn>80% alert</span></p>
                    </div>
                </div>
            </div>
            <div class="wx-tile">
                <p class="wx-cap">Spend trend, last 7 months</p>
                <div class="wx-bars">
                    @foreach ($bars as [$m, $h])
                        <span><i data-bar style="height: {{ $h }}%"></i>{{ $m }}</span>
                    @endforeach
                </div>
            </div>
        </div>
        <div>
            <p class="wx-cap">Latest transactions</p>
            <div class="wx-feed"><div class="wx-feed__list">
                @foreach ($new as [$k, $icon, $color, $title, $sub, $amt])
                    <div class="wx-row" data-loop-new="{{ $k }}">
                        <span class="wx-badge" style="background: {{ $color }}; {{ $icon === 'lpg-cylinder' ? 'color:#222' : '' }}"><x-glyph :name="$icon" class="wx-ic" /></span>
                        <div class="wx-t"><b>{{ $title }}</b><small>{{ $sub }} · just now</small></div>
                        <span class="wx-amt">{{ $r($amt) }}</span>
                    </div>
                @endforeach
                @foreach ($old as [$icon, $color, $title, $sub, $amt])
                    <div class="wx-row">
                        <span class="wx-badge" style="background: {{ $color }}"><x-glyph :name="$icon" class="wx-ic" /></span>
                        <div class="wx-t"><b>{{ $title }}</b><small>{{ $sub }}</small></div>
                        <span class="wx-amt">{{ $r($amt) }}</span>
                    </div>
                @endforeach
            </div>
            </div>
        </div>
    </div>
</div>
