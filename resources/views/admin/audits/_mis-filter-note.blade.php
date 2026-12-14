{{-- Shows (and keeps, via hidden inputs) the filters that arrive from the MIS / hospital report
     but have no dropdown on this list. Usage inside a list's filter <form>:
       @include('admin.audits._mis-filter-note', ['type' => 'medical', 'keep' => ['hospital_id', 'finding']]) --}}
@php
    $keep  = $keep ?? ['finding'];
    $notes = [];
    if (in_array('hospital_id', $keep) && request()->filled('hospital_id')) {
        $notes[] = 'Hospital: ' . (\App\Models\Hospital::find(request()->integer('hospital_id'))?->name ?? '#' . request('hospital_id'));
    }
    if (in_array('submitted_by', $keep) && request()->filled('submitted_by')) {
        $notes[] = 'Submitted by: ' . (\App\Models\User::find(request()->integer('submitted_by'))?->name ?? '#' . request('submitted_by'));
    }
    if (in_array('from', $keep) && (request()->filled('from') || request()->filled('to'))) {
        $notes[] = 'Submitted ' . (request('from') ? \Illuminate\Support\Carbon::parse(request('from'))->format('d M Y') : '…')
                 . ' – ' . (request('to') ? \Illuminate\Support\Carbon::parse(request('to'))->format('d M Y') : '…');
    }
    if (in_array('finding', $keep) && request()->filled('finding')) {
        $notes[] = 'Finding: ' . (\App\Services\MisService::findingLabel($type, request('finding')) ?? request('finding'));
    }
    $clearUrl = request()->fullUrlWithoutQuery($keep);
@endphp

@if ($notes)
    @foreach ($keep as $param)
        @if (request()->filled($param))
            <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
        @endif
    @endforeach
    <div class="basis-full w-full flex flex-wrap items-center gap-2 text-xs" style="flex-basis:100%;width:100%;">
        <span class="text-slate-500">Showing only:</span>
        @foreach ($notes as $n)
            <span class="inline-block px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-medium">{{ $n }}</span>
        @endforeach
        <a href="{{ $clearUrl }}" class="text-slate-500 hover:text-slate-800 underline">clear</a>
    </div>
@endif
