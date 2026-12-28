<style>
    #fast-forward, #fast-forward * { all: revert; box-sizing: border-box; }
    #fast-forward {
        position: fixed; right: 16px; bottom: 16px; z-index: 2147483647;
        display: flex; align-items: center; gap: 10px;
        margin: 0; padding: 6px; border-radius: 10px;
        background: #1f2f56; color: #1f2f56;
        font: 500 14px/1.2 system-ui, sans-serif;
    }
    #fast-forward.changed { background: #ffc53d; }
    #fast-forward button { padding: 0; border: 0; background: none; color: inherit; font: inherit; cursor: pointer; }
    #fast-forward .calendar { width: 60px; overflow: hidden; border-radius: 6px; background: #fff; text-align: center; }
    #fast-forward .month { display: block; padding: 2px 0; background: #d3303f; color: #fff; font-size: 11px; }
    #fast-forward .day { display: block; padding: 2px 0 4px; font-size: 20px; font-weight: 700; }
    #fast-forward .today { height: 30px; margin-right: 6px; padding: 0 9px; border: 1px solid; border-radius: 6px; }
    #fast-forward .today:hover { background: #fff; }
    #fast-forward :focus-visible { outline: 3px solid #6ea8fe; outline-offset: 2px; }
    /* Only here to open the browser's calendar next to the button. */
    #fast-forward input { position: absolute; left: 6px; bottom: 6px; width: 60px; height: 44px; opacity: 0; pointer-events: none; }
    @media print { #fast-forward { display: none; } }
</style>
<form id="fast-forward" @class(['changed' => $dateIsChanged]) method="post" action="{{ route('fast-forward') }}">
    @csrf
    <input type="date" name="date" value="{{ now()->format('Y-m-d') }}" required tabindex="-1" aria-hidden="true" onchange="this.form.requestSubmit()">
    <button type="button" class="calendar" title="Change the date" aria-label="Change the date. Your app is on {{ now()->format('j F Y') }}" onclick="this.previousElementSibling.showPicker()">
        <span class="month">{{ now()->format('M Y') }}</span>
        <span class="day">{{ now()->format('j') }}</span>
    </button>
    @if ($dateIsChanged)
        <button class="today" name="date" value="{{ date('Y-m-d') }}">Back to today</button>
    @endif
</form>
