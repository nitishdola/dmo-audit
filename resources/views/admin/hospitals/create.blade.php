@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Add Hospital</h1>
            <p class="text-sm text-slate-400 mt-1">
                Register an empanelled hospital so it can be linked to PMJAY treatments and audits.
            </p>
        </div>
        <a href="{{ route('admin.hospitals.index') }}" class="text-xs font-medium text-accent-700 hover:underline">
            ← Back to hospitals
        </a>
    </div>

    @include('admin.hospitals._errors')

    <form method="POST" action="{{ route('admin.hospitals.store') }}"
          class="max-w-lg p-6 border border-slate-200 rounded-lg bg-white space-y-5">
        @csrf

        @include('admin.hospitals._form')

        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                    class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                           hover:bg-accent-700 transition cursor-pointer">
                <i class="fa-solid fa-hospital text-xs"></i> Add hospital
            </button>
            <a href="{{ route('admin.hospitals.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Cancel</a>
        </div>
    </form>

@stop
