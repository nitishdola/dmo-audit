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
