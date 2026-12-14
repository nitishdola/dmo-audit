{{-- Print / Save as PDF. Usage: @include('admin._print-button', ['filename' => 'Telephonic-Audit-' . $audit->id])
     The browser's print dialog offers "Save as PDF"; $filename becomes the suggested PDF file name. --}}
<button type="button"
        onclick="(function(){var t=document.title;document.title={{ Js::from($filename ?? 'Audit') }};window.print();setTimeout(function(){document.title=t;},500);})()"
        title="Print, or choose “Save as PDF” as the printer"
        class="no-print h-9 inline-flex items-center gap-2 px-3.5 rounded-md border border-slate-300 bg-white text-sm text-slate-700 hover:bg-slate-50 transition cursor-pointer">
    <i class="fa-solid fa-print text-xs"></i> Print / Save PDF
</button>

