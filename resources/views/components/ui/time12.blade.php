@props([
    'name',
    'label' => null,
    'value' => null,
    'required' => false,
    'compact' => false,
])

@php
    $partName = function (string $suffix) use ($name): string {
        if (preg_match('/^(.*)\[([^\]]+)\]$/', $name, $matches)) {
            return $matches[1] . '[' . $matches[2] . '_' . $suffix . ']';
        }

        return $name . '_' . $suffix;
    };

    $dotPath = function (string $suffix) use ($partName): string {
        return str_replace(['[', ']'], ['.', ''], $partName($suffix));
    };

    $hourName = $partName('hour');
    $minuteName = $partName('minute');
    $periodName = $partName('period');
    $hourPath = $dotPath('hour');
    $minutePath = $dotPath('minute');
    $periodPath = $dotPath('period');

    $hasOld = old($hourPath) !== null || old($minutePath) !== null || old($periodPath) !== null;

    if ($hasOld) {
        $hour = old($hourPath, '');
        $minute = old($minutePath, '');
        $period = strtoupper((string) old($periodPath, 'AM'));
    } else {
        $hour = '';
        $minute = '';
        $period = 'AM';
        $raw = $value ? substr((string) $value, 0, 5) : '';
        if ($raw !== '' && preg_match('/^\d{1,2}:\d{2}$/', $raw)) {
            try {
                $carbon = \Carbon\Carbon::createFromFormat('H:i', $raw);
                $hour = (int) $carbon->format('g');
                $minute = $carbon->format('i');
                $period = $carbon->format('A');
            } catch (\Throwable) {
                // leave empty
            }
        }
    }

    $period = in_array($period, ['AM', 'PM'], true) ? $period : 'AM';
    $display = ($hour !== '' && $hour !== null && $minute !== '' && $minute !== null)
        ? sprintf('%d:%02d', (int) $hour, (int) $minute)
        : '';

    $hasError = $errors->has($name) || $errors->has($hourPath) || $errors->has($minutePath) || $errors->has($periodPath);
    $errorMessage = $errors->first($name)
        ?: ($errors->first($hourPath) ?: ($errors->first($minutePath) ?: $errors->first($periodPath)));

    $uid = 'time12_' . md5($name);
@endphp

@once
<script>
window.dmsTime12Picker = function (initial) {
    initial = initial || {};
    return {
        hour: initial.hour ?? '',
        minute: initial.minute ?? '',
        period: initial.period === 'PM' ? 'PM' : 'AM',
        display: initial.display ?? '',
        init() {
            const form = this.$el.closest('form');
            if (!form) return;
            form.addEventListener('submit', () => this.normalize());
        },
        onType() {
            this.display = String(this.display || '').replace(/[^\d:]/g, '').slice(0, 5);
        },
        setPeriod(next) {
            this.period = next === 'PM' ? 'PM' : 'AM';
            this.normalize();
        },
        normalize() {
            const raw = String(this.display || '').trim();
            if (!raw) {
                this.hour = '';
                this.minute = '';
                this.display = '';
                return;
            }

            let hours = null;
            let minutes = null;

            if (/^\d{1,2}:\d{1,2}$/.test(raw)) {
                const parts = raw.split(':');
                hours = parseInt(parts[0], 10);
                minutes = parseInt(parts[1], 10);
            } else if (/^\d{3,4}$/.test(raw)) {
                const padded = raw.padStart(4, '0');
                hours = parseInt(padded.slice(0, 2), 10);
                minutes = parseInt(padded.slice(2), 10);
            } else if (/^\d{1,2}$/.test(raw)) {
                hours = parseInt(raw, 10);
                minutes = 0;
            }

            if (hours === null || minutes === null || Number.isNaN(hours) || Number.isNaN(minutes)) {
                this.hour = '';
                this.minute = '';
                this.display = '';
                return;
            }

            if (hours === 0) {
                hours = 12;
                this.period = 'AM';
            } else if (hours > 12 && hours <= 23) {
                this.period = 'PM';
                hours = hours - 12;
            } else if (hours < 1 || hours > 12) {
                this.hour = '';
                this.minute = '';
                this.display = '';
                return;
            }

            if (minutes < 0 || minutes > 59) {
                this.hour = '';
                this.minute = '';
                this.display = '';
                return;
            }

            this.hour = hours;
            this.minute = String(minutes).padStart(2, '0');
            this.display = hours + ':' + this.minute;
        },
    };
};
</script>
@endonce

<div
    {{ $attributes->only('class')->merge(['class' => 'space-y-1']) }}
    x-data="dmsTime12Picker(@js([
        'hour' => $hour === '' || $hour === null ? '' : (int) $hour,
        'minute' => $minute === '' || $minute === null ? '' : sprintf('%02d', (int) $minute),
        'period' => $period,
        'display' => $display,
    ]))"
>
    @if ($label)
        <label for="{{ $uid }}" class="block text-sm font-medium text-gray-700">
            {{ \App\Support\TitleCase::format($label) }}
            @if ($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <div @class([
        'flex items-stretch overflow-hidden rounded-lg border bg-white shadow-sm transition focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20',
        'border-red-300' => $hasError,
        'border-gray-300' => ! $hasError,
        'h-9' => $compact,
        'h-10' => ! $compact,
    ])>
        <div class="relative flex min-w-0 flex-1 items-center">
            <span class="pointer-events-none absolute left-2.5 text-slate-400" aria-hidden="true">
                <svg class="{{ $compact ? 'h-3.5 w-3.5' : 'h-4 w-4' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l3.5 2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <input
                id="{{ $uid }}"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                placeholder="e.g. 9:30"
                x-model="display"
                @input="onType()"
                @blur="normalize()"
                @keydown.enter.prevent="normalize()"
                class="{{ $compact ? 'pl-8 pr-2 text-xs' : 'pl-9 pr-3 text-sm' }} w-full border-0 bg-transparent font-medium tabular-nums text-slate-800 placeholder:font-normal placeholder:text-slate-400 focus:outline-none focus:ring-0"
            />
        </div>

        <div class="flex shrink-0 border-l border-gray-200 bg-slate-50 p-0.5 gap-0.5">
            <button
                type="button"
                @click="setPeriod('AM')"
                :class="period === 'AM'
                    ? 'bg-white text-indigo-700 shadow-sm ring-1 ring-slate-200'
                    : 'text-slate-500 hover:text-slate-700'"
                class="{{ $compact ? 'px-2 text-[11px]' : 'px-2.5 text-xs' }} rounded-md font-semibold transition"
            >AM</button>
            <button
                type="button"
                @click="setPeriod('PM')"
                :class="period === 'PM'
                    ? 'bg-white text-indigo-700 shadow-sm ring-1 ring-slate-200'
                    : 'text-slate-500 hover:text-slate-700'"
                class="{{ $compact ? 'px-2 text-[11px]' : 'px-2.5 text-xs' }} rounded-md font-semibold transition"
            >PM</button>
        </div>
    </div>

    <input type="hidden" name="{{ $hourName }}" :value="hour">
    <input type="hidden" name="{{ $minuteName }}" :value="minute">
    <input type="hidden" name="{{ $periodName }}" :value="period">

    @if (! $compact)
        <p class="text-[11px] text-slate-400">Type <span class="font-medium text-slate-500">9:30</span> or <span class="font-medium text-slate-500">930</span>, then tap AM / PM.</p>
    @endif

    @if ($hasError)
        <p class="text-xs text-red-600">{{ $errorMessage }}</p>
    @endif
</div>
