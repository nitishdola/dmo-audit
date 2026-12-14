@extends('admin.layout.app')
@section('main_content')

    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Add DMO</h1>
            <p class="text-sm text-slate-400 mt-1">
                Create a District Medical Officer account. They'll verify via OTP on first login.
            </p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-medium text-accent-700 hover:underline">
            ← Back to dashboard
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

    <form method="POST" action="{{ route('admin.dmos.store') }}"
          class="max-w-lg p-6 border border-slate-200 rounded-lg bg-white space-y-5">
        @csrf

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Full name</span>
            <input type="text" name="name" value="{{ old('name') }}" required
                   placeholder="e.g. Dr. Anjali Sharma"
                   class="h-9 w-full px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
        </label>

        <label class="block">
            <span class="block text-xs font-medium text-slate-500 mb-1.5">Mobile number</span>
            <input type="tel" name="mobile" value="{{ old('mobile') }}" required
                   pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile number"
                   class="h-9 w-full px-2.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 num
                          focus:outline-none focus:ring-2 focus:ring-accent-600/30 focus:border-accent-600">
            <span class="block text-xs text-slate-400 mt-1">Used for OTP login — no password needed.</span>
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                    class="h-9 inline-flex items-center gap-2 px-4 rounded-md bg-accent-600 text-white text-sm font-medium
                           hover:bg-accent-700 transition cursor-pointer">
                <i class="fa-solid fa-user-plus text-xs"></i> Create DMO
            </button>
            <a href="{{ route('admin.dashboard') }}" class="text-sm text-slate-500 hover:text-slate-800">Cancel</a>
        </div>
    </form>

@stop
