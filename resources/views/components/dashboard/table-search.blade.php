@props(['value' => '', 'placeholder' => 'Cari...'])

@php
    $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
@endphp

<form method="GET" class="p-4 border-b border-slate-200 space-y-3">
    <div class="flex gap-3">
        <div class="relative flex-1">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                </svg>
            </div>
            <input
                type="text"
                name="q"
                value="{{ $value }}"
                placeholder="{{ $placeholder }}"
                class="block w-full rounded-lg border border-slate-300 bg-white pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500"
            >
        </div>
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
            </svg>
            Cari
        </button>
    </div>

    <div class="flex flex-wrap items-center gap-3" x-data>
        {{ $filters ?? '' }}

        <div class="ml-auto flex items-center gap-2">
            <span class="text-sm text-slate-500">Tampilkan</span>
            <select name="per_page" @change="$el.form.submit()" class="{{ $selectClass }}">
                @foreach (\App\Http\Controllers\Controller::PER_PAGE_OPTIONS as $option)
                    <option value="{{ $option }}" @selected((int) request('per_page', 15) === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
    </div>
</form>
