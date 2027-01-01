@php
    $r = fn (int $rupees) => \App\Support\Money::whole($rupees * 100);
    $name = config('app.name');
    $linkedin = config('app.developer_linkedin');
    $title = $name.': expense tracker and family budget for India';
    $plural = $visits === 1 ? 'visit' : 'visits';
    $asset = fn (string $p) => asset('assets/'.$p).'?v='.(@filemtime(public_path('assets/'.$p)) ?: 1);
@endphp
<!DOCTYPE html>
<!-- type: software; deal: hero collage (UI collage cut by its frame), nav nav-mega, footer footer-statement, close close-word, rhythm surface-pairs, buttons tonal, mark wordmark, ground sky, palette white-link-blue with the app's green accent, type instrument, radius round.
     effect: grain-gradient in the hero frame. moments: iris-opens (#lists), liquid-type (#free). -->
<html lang="en" data-type="software" data-radius="round" data-ground="sky" data-buttons="tonal" data-motion="on">
    <head>
        @include('layouts.head')
        <title>{{ $title }}</title>
        @include('layouts.seo', [
            'title' => $title,
            'description' => 'A free expense tracker and budget app for families in India. Personal spending stays in your own list, the household budget lives in a shared one. Bills, EMIs, goals, reports and a PIN lock.',
        ])
        <meta name="page-type" content="software">
        <meta name="site-kind" content="software">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wdth,wght@75..100,400..700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ $asset('taste/system.css') }}">
        <link rel="stylesheet" href="{{ $asset('taste/ui/cards.css') }}">
        <link rel="stylesheet" href="{{ $asset('taste/motion/motion.css') }}">
        <link rel="stylesheet" href="{{ $asset('taste/backgrounds/backgrounds.css') }}">
        <link rel="stylesheet" href="{{ $asset('taste/layout/layout.css') }}">
        <link rel="stylesheet" href="{{ $asset('taste/icons/icon.css') }}">
        <link rel="stylesheet" href="{{ $asset('taste/ui/base.css') }}">
        <style>
            :root {
                --font-display: "Instrument Sans", system-ui, sans-serif;
                --font-text: "Instrument Sans", system-ui, sans-serif;
                --font-mono: "DM Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
                --display-weight: 500; --display-tracking: -0.028em; --display-tracking-xl: -0.036em; --display-stretch: 96%; --ly-scale: 1.04;
            }
        </style>
        <link rel="stylesheet" href="{{ $asset('welcome/welcome.css') }}">
        <script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
        <script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
        <link rel="modulepreload" href="{{ $asset('taste/moments/moments.js') }}">
        <link rel="modulepreload" href="{{ $asset('taste/moments/lib.js') }}">
    </head>
    <body>
        <header class="nav">
            <div class="wrap nav__bar">
                <a class="skip-link" href="#top">Skip to content</a>
                <a class="nav__logo" href="#top">{{ $name }}</a>
                <nav class="nav__links" aria-label="Main">
                    <div class="nav__item"><a class="nav__link" href="#lists">Lists</a></div>
                    <div class="nav__item">
                        <a class="nav__link" href="#features">Features <svg class="chev" viewBox="0 0 12 12" aria-hidden="true"><path d="M3 4.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                        <div class="nav__menu">
                            <div class="wrap grid">
                                <div class="menu-col span-3">
                                    <p class="t-label">Track</p>
                                    <a href="#features">Reports<span>Weekly to all-time, by category</span></a>
                                    <a href="#features">Categories<span>109 ready, with icons and colours</span></a>
                                    <a href="#features">Bills and EMIs<span>Due dates before they pass</span></a>
                                </div>
                                <div class="menu-col span-3">
                                    <p class="t-label">Plan</p>
                                    <a href="#features">Goals<span>Savings that fill as you add</span></a>
                                    <a href="#lists">Family budget<span>One shared list, invite codes</span></a>
                                    <a href="#features">PIN lock<span>Locks when you leave the app</span></a>
                                </div>
                                <a class="menu-card span-3 start-10" href="#lists">
                                    <div class="panel"><div class="stage"><div class="at-corner" style="--ax: 24px; --ay: 24px">
                                        <div class="ui wx" style="width: 230px">
                                            <div class="wx-row"><span class="wx-badge" style="background:#7cb342"><x-glyph name="shopping-cart" class="wx-ic" /></span><div class="wx-t"><b>Monthly grocery</b><small>Added by Asha</small></div><span class="wx-amt">{{ $r(3420) }}</span></div>
                                        </div>
                                    </div></div></div>
                                    <span class="t-card">Two lists, one login</span>
                                    <span class="t-small muted">Personal or Family, per transaction.</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="nav__item"><a class="nav__link" href="#import">Import</a></div>
                    <div class="nav__item"><a class="nav__link" href="#install">Install</a></div>
                </nav>
                <div class="nav__actions">
                    <button type="button" class="wx-theme" data-theme-toggle aria-label="Switch between light and dark"><svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg><svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button>
                    <a class="nav__link" href="{{ route('login') }}">Log in</a>
                    <a class="btn btn--primary" href="{{ route('register') }}">Create your account</a>
                </div>
                <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu">
                    <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
            </div>
        </header>

        <main id="top">
            {{-- 1. Hero: the dashboard working. Entrance on load; one loop (three new transactions, the ring, the trend); grain-gradient ground. --}}
            <section class="hero hero--collage" data-enter aria-labelledby="hero-h">
                <div class="wrap"><div class="hero-text grid hero__grid">
                    <div class="hero__text span-5">
                        <h1 id="hero-h">Personal finance app for families in India</h1>
                        <p class="hero__lead">Keep your own spending in a personal list and the household budget in a shared one. Free, with <span data-m-count>109</span> ready categories in rupees.</p>
                        <div class="btn-row">
                            <a class="btn btn--primary" href="{{ route('register') }}">Create your account<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
                            <a class="btn btn--secondary" href="{{ route('login') }}">Log in</a>
                        </div>
                        <p class="hero__proof">Budgets warn you at 80% and 100%.</p>
                    </div>
                    <div class="hero__art span-6 start-7" data-fx="grain-gradient" data-fx-seed="7" data-m-loop role="img" aria-label="The {{ $name }} dashboard: a budget ring filling as Weekly vegetables, Gas cylinder and School fees arrive in the latest transactions">
                        <div class="ly-piece ly-piece--main" aria-hidden="true">
                            @include('welcome.hero-window')
                        </div>
                    </div>
                </div></div>
            </section>

            {{-- 2. Personal and family: the two real lists, and a transaction switched from one to the other. Moment: iris-opens. --}}
            <section class="section ground-inverse" id="lists" aria-labelledby="lists-h" data-moment="iris-opens" data-moment-opts='{"from": "base"}'>
                <div class="wrap">
                    <div class="section-head">
                        <h2 id="lists-h">Two lists, one login.</h2>
                        <p>Mark each transaction Personal or Family. Personal ones stay in your own list. Family ones go to the shared budget and show who added them.</p>
                    </div>
                    <div class="lists" data-m-loop role="img" aria-label="Weekly vegetables, {{ $r(1240) }}, switched from Personal to Family and moving from My Money to the Family budget">
                        <div class="ui wx wx-list" aria-hidden="true">
                            <div class="wx-h"><b>My Money</b><span class="wx-chip wx-chip--plain">Personal</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#2dcca7"><x-glyph name="dumbbell" class="wx-ic" /></span><div class="wx-t"><b>Gym fee</b><small>Gym</small></div><span class="wx-amt">{{ $r(1500) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#c0604a"><x-glyph name="coffee" class="wx-ic" /></span><div class="wx-t"><b>Coffee with Neha</b><small>Coffee</small></div><span class="wx-amt">{{ $r(240) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#d4c84a"><x-glyph name="library-big" class="wx-ic" /></span><div class="wx-t"><b>Two paperbacks</b><small>Books</small></div><span class="wx-amt">{{ $r(499) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#4a90e2"><x-glyph name="bus" class="wx-ic" /></span><div class="wx-t"><b>Metro card top-up</b><small>Bus Fare</small></div><span class="wx-amt">{{ $r(500) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#4caf50"><x-glyph name="utensils-crossed" class="wx-ic" /></span><div class="wx-t"><b>Dinner out</b><small>Dining</small></div><span class="wx-amt">{{ $r(1120) }}</span></div>
                            <div class="wx-row" data-move-left data-seg-on>
                                <span class="wx-badge" style="background:#7cb342"><x-glyph name="shopping-cart" class="wx-ic" /></span>
                                <div class="wx-t"><b>Weekly vegetables</b><small>Grocery</small></div>
                                <span class="wx-seg"><span data-seg-personal>Personal</span><span data-seg-family>Family</span></span>
                                <span class="wx-amt">{{ $r(1240) }}</span>
                            </div>
                        </div>
                        <div class="ui wx wx-list" aria-hidden="true">
                            <div class="wx-h"><b>Family budget</b><span class="wx-chip">Family</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#3c9ad8"><x-glyph name="house" class="wx-ic" /></span><div class="wx-t"><b>Rent</b><small>Rent · added by Rohan</small></div><span class="wx-amt">{{ $r(22000) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#ffc800;color:#222"><x-glyph name="graduation-cap" class="wx-ic" /></span><div class="wx-t"><b>School fees</b><small>Education · added by Asha</small></div><span class="wx-amt">{{ $r(18500) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#e0662a"><x-glyph name="zap" class="wx-ic" /></span><div class="wx-t"><b>Electricity bill</b><small>Bills/Utilities · added by Rohan</small></div><span class="wx-amt">{{ $r(2180) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#e2e02a;color:#222"><x-glyph name="lpg-cylinder" class="wx-ic" /></span><div class="wx-t"><b>Gas cylinder</b><small>Gas Cylinder · added by Asha</small></div><span class="wx-amt">{{ $r(903) }}</span></div>
                            <div class="wx-row"><span class="wx-badge" style="background:#7cb342"><x-glyph name="shopping-cart" class="wx-ic" /></span><div class="wx-t"><b>Monthly grocery</b><small>Grocery · added by Asha</small></div><span class="wx-amt">{{ $r(3420) }}</span></div>
                            <div class="wx-row" data-move-right>
                                <span class="wx-badge" style="background:#7cb342"><x-glyph name="shopping-cart" class="wx-ic" /></span>
                                <div class="wx-t"><b>Weekly vegetables</b><small>Grocery · added by Rohan</small></div>
                                <span class="wx-amt">{{ $r(1240) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Features: reports (wide), categories, bills, goals, PIN. Each card's panel is its own loop. --}}
            <section class="section" id="features" aria-labelledby="features-h">
                <div class="wrap">
                    <div class="section-head">
                            <h2 id="features-h">Budgets, bills, goals and reports.</h2>
                        </div>
                        <div class="grid">
                            <article class="card card--row card--open span-6">
                                <h3>Reports for any stretch of time</h3>
                                <p>Weekly, monthly, yearly, financial year or all time, with a drilldown into each category.</p>
                                <div class="panel" data-m-loop>
                                    <div class="stage stage--fade-b"><div class="at-corner" style="--ax: 32px; --ay: 32px; width: min(520px, calc(100% - 64px))">
                                        <div class="ui wx" aria-hidden="true">
                                            <div class="wx-h"><b>Top spend areas</b>
                                                <span class="wx-tabs"><span>Week</span><span>Month</span><span>Year</span><span>FY</span><span>All</span></span>
                                            </div>
                                            <div class="wx-donut">
                                                <svg viewBox="0 0 120 120">
                                                    <circle cx="60" cy="60" r="50" stroke="color-mix(in oklab, var(--wx-frag-ink) 10%, transparent)" />
                                                    @php $off = 0; @endphp
                                                    @foreach ([[3521, '#3c9ad8'], [2055, '#7cb342'], [1018, '#ffb300'], [915, '#ff9800'], [2491, '#9ca3af']] as $i => [$bp, $col])
                                                        <circle class="seg" cx="60" cy="60" r="50" stroke="{{ $col }}" pathLength="10000" style="--len: {{ $bp }}; --i: {{ $i }}; stroke-dasharray: {{ $bp }} 10000; stroke-dashoffset: -{{ $off }}" />
                                                        @php $off += $bp; @endphp
                                                    @endforeach
                                                </svg>
                                                <div class="wx-leg">
                                                    @foreach ([['Rent', '#3c9ad8', '35%'], ['Grocery', '#7cb342', '21%'], ['Bills/Utilities', '#ffb300', '10%'], ['Food & Drinks', '#ff9800', '9%']] as [$n, $c, $p])
                                                        <div><i style="background: {{ $c }}"></i><b>{{ $n }}</b><span class="wx-mute">{{ $p }}</span></div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div></div>
                                </div>
                            </article>
                            <article class="card card--row card--open span-6">
                                <h3>109 ready categories</h3>
                                <p>91 for spending and 18 for income, each with an icon and a colour. A gas cylinder is among them.</p>
                                <div class="panel" data-m-loop>
                                    <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max: 340px; --ax: 24px; --ay: 32px; --ay-sm: 24px">
                                        <div class="ui wx" aria-hidden="true">
                                            <div class="wx-suggest"><x-glyph name="search" class="wx-ic" /><span>Where did you spend?</span></div>
                                            <div class="wx-cat">
                                                @foreach ([['shopping-cart', '#7cb342', 'Grocery'], ['house', '#3c9ad8', 'Rent'], ['receipt-text', '#ffb300', 'Bills'], ['lpg-cylinder', '#e2e02a', 'Gas Cylinder'], ['graduation-cap', '#ffc800', 'Education'], ['coffee', '#c0604a', 'Coffee'], ['bus', '#4a90e2', 'Bus Fare'], ['dumbbell', '#2dcca7', 'Gym']] as $i => [$ic, $col, $lab])
                                                    <div data-pop style="--i: {{ $i }}"><span class="wx-badge" style="background: {{ $col }}; {{ in_array($ic, ['lpg-cylinder', 'graduation-cap']) ? 'color:#222' : '' }}"><x-glyph :name="$ic" class="wx-ic" /></span>{{ $lab }}</div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div></div>
                                </div>
                            </article>
                        </div>
                </div>
            </section>

            <section class="section ground-surface" id="track" aria-labelledby="track-h">
                <div class="wrap">
                    <div class="section-head">
                        <h2 id="track-h">Bills, goals and a PIN lock.</h2>
                    </div>
                    <div class="grid">
                        <article class="card card--row card--open span-4">
                            <h3>Bill and EMI reminders</h3>
                            <p>Bills and EMIs show how many days are left, so nothing goes late.</p>
                            <div class="panel" data-m-loop>
                                <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max: 340px; --ax: 24px; --ay: 32px; --ay-sm: 24px">
                                    <div class="ui wx" aria-hidden="true">
                                        <div class="wx-row"><span class="wx-badge" style="background:#e0662a"><x-glyph name="zap" class="wx-ic" /></span><div class="wx-t"><b>Electricity bill</b><small>{{ $r(2180) }}</small></div>
                                            <span class="wx-due wx-stack"><span class="wx-chip wx-chip--plain" data-tick="a">Due in 3 days</span><span class="wx-chip wx-chip--plain" data-tick="b">Due in 2 days</span><span class="wx-chip wx-chip--warn" data-tick="c">Due tomorrow</span><span class="wx-chip wx-chip--warn" data-tick="d">Due today</span></span></div>
                                        <div class="wx-row"><span class="wx-badge" style="background:#3c9ad8"><x-glyph name="landmark" class="wx-ic" /></span><div class="wx-t"><b>Home loan EMI</b><small>{{ $r(12500) }}</small></div><span class="wx-chip wx-chip--plain">Due in 9 days</span></div>
                                        <div class="wx-row"><span class="wx-badge" style="background:#40b8f0"><x-glyph name="tv" class="wx-ic" /></span><div class="wx-t"><b>Cable</b><small>{{ $r(450) }}</small></div><span class="wx-chip wx-chip--plain">Due in 14 days</span></div>
                                    </div>
                                </div></div>
                            </div>
                        </article>
                        <article class="card card--row card--open span-4">
                            <h3>Savings goals that fill</h3>
                            <p>Add money to a goal and the bar moves towards its target.</p>
                            <div class="panel" data-m-loop>
                                <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max: 340px; --ax: 24px; --ay: 32px; --ay-sm: 24px">
                                    <div class="ui wx" aria-hidden="true">
                                        <div class="wx-goal"><div class="wx-goal__top"><b>New laptop</b><span class="wx-mute">{{ $r(54000) }} of {{ $r(90000) }}</span></div><div class="wx-track"><i style="--to: .6"></i></div></div>
                                        <div class="wx-goal"><div class="wx-goal__top"><b>Goa trip</b><span class="wx-mute">{{ $r(21000) }} of {{ $r(60000) }}</span></div><div class="wx-track"><i style="--to: .35"></i></div></div>
                                        <div class="wx-goal"><div class="wx-goal__top"><b>Emergency fund</b><span class="wx-mute">{{ $r(70000) }} of {{ $r(100000) }}</span></div><div class="wx-track"><i style="--to: .7"></i></div></div>
                                    </div>
                                </div></div>
                            </div>
                        </article>
                        <article class="card card--row card--open span-4">
                            <h3>PIN lock for the app</h3>
                            <p>Set a 4-digit PIN. The app asks for it when you come back.</p>
                            <div class="panel" data-m-loop>
                                <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max: 340px; --ax: 24px; --ay: 32px; --ay-sm: 24px">
                                    <div class="wx-pin" aria-hidden="true">
                                        <div class="wx-pin__dots"><i></i><i></i><i></i><i></i></div>
                                        <div class="wx-pad"><span data-key="1">1</span><span data-key="2">2</span><span data-key="3">3</span><span data-key="4">4</span><span>5</span><span>6</span></div>
                                    </div>
                                </div></div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            {{-- 4. Import, family groups, install. --}}
            <section class="section" id="more" aria-labelledby="more-h">
                <div class="wrap">
                    <div class="section-head">
                        <h2 id="more-h">Bring your history and your family.</h2>
                    </div>
                    <div class="grid">
                        <article class="card card--row card--open span-4" id="import">
                            <h3>Moneyview CSV import</h3>
                            <p>Upload the export and each row becomes a transaction in the right category.</p>
                            <div class="panel" data-m-loop>
                                <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max: 360px; --ax: 24px; --ay: 32px; --ay-sm: 24px">
                                    <div class="ui wx" aria-hidden="true">
                                        <div class="wx-csv"><code>12/01, Weekly vegetables, 1240</code><x-glyph name="arrow-right" class="wx-ic wx-arrow" />
                                            <span class="wx-csv__tx" data-conv="1"><span class="wx-badge" style="background:#7cb342"><x-glyph name="shopping-cart" class="wx-ic" /></span><span class="wx-t"><b>Weekly vegetables</b></span><span class="wx-amt">{{ $r(1240) }}</span></span></div>
                                        <div class="wx-csv"><code>13/01, Gas cylinder, 903</code><x-glyph name="arrow-right" class="wx-ic wx-arrow" />
                                            <span class="wx-csv__tx" data-conv="2"><span class="wx-badge" style="background:#e2e02a;color:#222"><x-glyph name="lpg-cylinder" class="wx-ic" /></span><span class="wx-t"><b>Gas cylinder</b></span><span class="wx-amt">{{ $r(903) }}</span></span></div>
                                        <div class="wx-csv"><code>14/01, School fees, 18500</code><x-glyph name="arrow-right" class="wx-ic wx-arrow" />
                                            <span class="wx-csv__tx" data-conv="3"><span class="wx-badge" style="background:#ffc800;color:#222"><x-glyph name="graduation-cap" class="wx-ic" /></span><span class="wx-t"><b>School fees</b></span><span class="wx-amt">{{ $r(18500) }}</span></span></div>
                                    </div>
                                </div></div>
                            </div>
                        </article>
                        <article class="card card--row card--open span-4">
                            <h3>Family groups with invite codes</h3>
                            <p>Share the invite code and everyone joins the same shared list and budget.</p>
                            <div class="panel" data-m-loop>
                                <div class="stage"><div class="at-rise fit" style="--fit-max: 360px; --ax: 16px; --ay: 24px; --ay-sm: 16px; ">
                                    <div class="ui wx" aria-hidden="true">
                                        <svg class="wx-hub" viewBox="0 0 320 250" preserveAspectRatio="xMidYMid meet">
                                            @foreach ([[56, 56], [264, 56], [56, 194], [264, 194]] as [$x, $y])
                                                <path class="ln" d="M160 125 L{{ $x }} {{ $y }}" />
                                                <path class="pulse" d="M160 125 L{{ $x }} {{ $y }}" pathLength="120" />
                                            @endforeach
                                            <circle class="core" cx="160" cy="125" r="34" />
                                            <text class="core-t" x="160" y="123">Family</text><text class="core-t" x="160" y="140">budget</text>
                                            @foreach ([[56, 56, 'Rohan'], [264, 56, 'Asha'], [56, 194, 'Aarav'], [264, 194, 'Meera']] as [$x, $y, $who])
                                                <circle class="node" cx="{{ $x }}" cy="{{ $y }}" r="24" />
                                                <text x="{{ $x }}" y="{{ $y + 4 }}">{{ $who }}</text>
                                            @endforeach
                                            <text class="code" x="160" y="238">Invite code</text>
                                        </svg>
                                    </div>
                                </div></div>
                            </div>
                        </article>
                        <article class="card card--row card--open span-4" id="install">
                            <h3>Installable app, dark mode, backups</h3>
                            <p>Add it to your home screen, switch to dark mode in one tap, and export your data whenever you like. Backups run daily.</p>
                            <div class="panel" data-m-loop>
                                <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max: 360px; --ax: 24px; --ay: 32px; --ay-sm: 24px">
                                    <div class="ui wx" aria-hidden="true">
                                        <div class="wx-app">
                                            <div class="wx-phone"><div class="wx-phone__grid">
                                                <i></i><i></i><i></i><i></i><i></i>
                                                <x-application-logo class="wx-logo" />
                                                <i></i><i></i><i></i><i></i><i></i><i></i>
                                            </div></div>
                                            <div class="wx-theme-row"><x-glyph name="sun" class="wx-ic" /><span class="wx-switch"></span><x-glyph name="moon" class="wx-ic" /></div>
                                        </div>
                                    </div>
                                </div></div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            {{-- 5. Statement. Moment: liquid-type on the headline. --}}
            <section class="section ground-surface" id="free" aria-labelledby="free-h">
                <div class="wrap">
                    <div class="grid">
                        <div class="span-6" data-moment="liquid-type" data-moment-opts='{"strength": 1}'>
                            <h2 id="free-h" class="wx-big mo-lt__type">Free for families in India.</h2>
                            <p class="wx-lede">Start with your own list. Add your family when you are ready.</p>
                        </div>
                        <ul class="wx-facts span-6 start-7">
                            <li>Categories<span>91 for spending, 18 for income</span></li>
                            <li>Reports<span>Week to all time</span></li>
                            <li>Safety<span>PIN lock, data export, daily backups</span></li>
                            <li>Phone<span>Installs as an app</span></li>
                        </ul>
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer closing footer--statement" id="contact" aria-labelledby="close-h">
            <div class="wrap">
                <div class="closing__cta close--word">
                    <div class="section-head--split">
                        <div><h2 id="close-h">Start with your own budget.</h2><p class="t-lead">Free to use. Bring your history with a Moneyview CSV.</p></div>
                        <a class="btn btn--primary" href="{{ route('register') }}">Create your account<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
                    </div>
                    <p class="close__word" aria-hidden="true">{{ $name }}</p>
                </div>
                <div class="closing__links">
                    <div class="grid">
                        <div class="span-6 stack-4">
                            <a class="nav__logo" href="#top">{{ $name }}</a>
                            <p class="footer__lede">An expense tracker and family budget for India.</p>
                        </div>
                        <div class="span-3 start-7 footer__col"><h3>Product</h3><ul><li><a href="#lists">Lists</a></li><li><a href="#features">Features</a></li><li><a href="#import">Import</a></li><li><a href="#install">Install</a></li></ul></div>
                        <div class="span-3 start-10 footer__col"><h3>Account</h3><ul><li><a href="{{ route('login') }}">Log in</a></li><li><a href="{{ route('register') }}">Create your account</a></li></ul></div>
                    </div>
                    <div class="footer__legal">
                        <span>&copy; {{ date('Y') }} {{ $name }}</span>
                        <span class="wx-visits">{{ \App\Support\SiteStat::group($visits) }} {{ $plural }}</span>
                        <span>
                            @if ($linkedin)
                                Built by <a class="link" href="{{ $linkedin }}" target="_blank" rel="noopener">Brijesh Chaturvedi</a>
                            @else
                                Built by Brijesh Chaturvedi
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </footer>

        <script src="{{ $asset('welcome/welcome.js') }}" defer></script>
        <script type="module" src="{{ $asset('taste/system.js') }}"></script>
        <script type="module" src="{{ $asset('taste/motion/motion.js') }}"></script>
        <script type="module" src="{{ $asset('taste/layout/layout.js') }}"></script>
    </body>
</html>
