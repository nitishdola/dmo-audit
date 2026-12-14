@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Edit DMO</h1>
            <p class="text-sm text-slate-400 mt-1">{{ $dmo->name }}</p>
        </div>
        <a href="{{ route('admin.dmos.index') }}" class="text-xs font-medium text-accent-700 hover:underline">
            ← Back to DMOs
        </a>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 border border-red-200 bg-red-50/50 rounded-lg">
            <p class="text-xs font-semibold text-red-700 mb-1.5">Please fix the following:</p>
            <ul class="text-xs text-red-600 list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.dmos.update', $dmo) }}"
          class="max-w-lg p-6 border border-slate-200 rounded-lg bg-white space-y-5">
        @csrf
        @method('PUT')

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Full name</span>
            <input type="text" name="name" value="{{ old('name', $dmo->name) }}" required
                   class="h-9 w-full px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Mobile number</span>
            <input type="tel" name="mobile" value="{{ old('mobile', $dmo->mobile) }}" required
                   pattern="[0-9]{10}" maxlength="10"
                   class="h-9 w-full px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 num
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                    class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                           hover:bg-accent-700 transition cursor-pointer">
                <i class="fa-solid fa-check text-xs"></i> Save changes
            </button>
            <a href="{{ route('admin.dmos.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Cancel</a>
        </div>
    </form>

    <div class="max-w-lg mt-6 p-4 border border-slate-200 rounded-lg bg-slate-50/60 flex items-center justify-between">
        <div>
            <p class="text-sm font-medium">
                Status:
                @if ($dmo->isActive())
                    <span class="text-emerald-600">Active</span>
                @else
                    <span class="text-red-600">Deactivated</span>
                @endif
            </p>
            <p class="text-xs text-slate-400 mt-0.5">
                @if ($dmo->isActive())
                    This DMO can currently log in and submit audits.
                @else
                    This DMO cannot log in until reactivated.
                @endif
            </p>
        </div>

        <form method="POST"
              action="{{ route($dmo->isActive() ? 'admin.dmos.deactivate' : 'admin.dmos.activate', $dmo) }}"
              onsubmit="return confirm('{{ $dmo->isActive() ? 'Deactivate this DMO? They will no longer be able to log in.' : 'Reactivate this DMO?' }}');">
            @csrf
            @method('PATCH')
            <button type="submit"
                    class="h-9 inline-flex items-center gap-2 px-4 rounded-md text-sm font-medium transition
                           {{ $dmo->isActive()
                                ? 'bg-red-50 text-red-600 hover:bg-red-100'
                                : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100' }}">
                <i class="fa-solid {{ $dmo->isActive() ? 'fa-ban' : 'fa-rotate-left' }} text-xs"></i>
                {{ $dmo->isActive() ? 'Deactivate' : 'Activate' }}
            </button>
        </form>
    </div>

@stop
