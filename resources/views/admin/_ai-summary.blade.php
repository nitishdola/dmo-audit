{{-- AI summary of Telephonic conclusions/observations, Live audit findings and Medical audit overall remarks.
     Generated on demand (button) via admin.dashboard.ai-summary, using the dashboard's current filters. --}}
@php
    $aiParams = array_filter([
        'dmo_id'      => request('dmo_id'),
        'hospital_id' => request('hospital_id'),
        'from'        => $from->toDateString(),
        'to'          => $to->toDateString(),
    ]);
@endphp

<section class="mb-16 print-avoid-break" id="ai-summary"
         data-url="{{ route('admin.dashboard.ai-summary') }}"
         data-params="{{ json_encode($aiParams) }}">
    <div class="mb-6">
        <h2 class="text-sm font-semibold mb-1 flex items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles text-accent-600 text-xs"></i> AI summary
        </h2>
        <!-- <p class="text-xs text-slate-400">
            Claude reads the audits in the current filter and summarises them. Patient names and phone numbers are not sent.
            AI can make mistakes. Open the audits before acting on a finding.
        </p> -->
    </div>

    <div class="grid lg:grid-cols-2 xl:grid-cols-3 gap-4 items-start">
        @foreach (['telephonic' => ['Telephonic audits', 'Conclusions & observations',  'bg-tele-500'],
                   'live'       => ['Live audits',       'Bedside findings & remarks',  'bg-live-500'],
                   'medical'    => ['Medical audits',    'Overall remarks',             'bg-med-500']] as $type => [$title, $sub, $dot])
            <div class="ai-card border border-slate-200 rounded-lg bg-white p-5 flex flex-col" data-type="{{ $type }}">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <p class="text-sm font-semibold flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $title }}</p>
                        <p class="text-xs text-slate-400 mt-0.5">{{ $sub }}</p>
                    </div>
                    <button type="button" data-action="generate"
                            class="no-print shrink-0 h-8 inline-flex items-center gap-2 px-3 rounded-md bg-slate-900 text-white text-xs font-medium hover:bg-slate-700 transition cursor-pointer disabled:opacity-50 disabled:cursor-wait">
                        <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i> <span>Generate summary</span>
                    </button>
                </div>
                <div class="ai-body text-sm text-slate-600 grow">
                    <p class="text-xs text-slate-400">Click <span class="font-medium text-slate-500">Generate summary</span> to analyse these audits.</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

<script>
(function () {
    const root = document.getElementById('ai-summary');
    if (!root) return;
    const url = root.dataset.url;
    const params = JSON.parse(root.dataset.params || '{}');

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const list = (items, cls = '') => items.length
        ? `<ul class="space-y-1.5 ${cls}">${items.map(i => `<li class="flex gap-2"><span class="text-slate-300">•</span><span>${esc(i)}</span></li>`).join('')}</ul>` : '';
    const heading = t => `<p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mt-5 mb-2">${t}</p>`;
    const toneFor = name => /^audits$/i.test(name) ? 'bg-slate-100 text-slate-700'
        : /not genuine|out of pocket|money charged|not found|no scar/i.test(name) ? 'bg-red-50 text-red-600'
        : /not collected|photo check/i.test(name) ? 'bg-amber-50 text-amber-700'
        : /suspicious/i.test(name) ? 'bg-amber-50 text-amber-700'
        : /^genuine/i.test(name) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600';

    function render(card, d) {
        const body = card.querySelector('.ai-body');
        if (!d.count) { body.innerHTML = '<p class="text-xs text-slate-400">No audits in this filter.</p>'; return; }

        let html = '';
        if (d.breakdown) {
            html += `<div class="flex flex-wrap gap-1.5 mb-4">${Object.entries(d.breakdown).map(([k, n]) =>
                `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-xs font-medium ${toneFor(k)}">${esc(k)} <span class="font-mono">${n}</span></span>`).join('')}</div>`;
        }
        const s = d.summary;
        if (!s) { body.innerHTML = html + '<p class="text-xs text-slate-400">No remarks were written for these audits.</p>'; return; }

        if (s.headline) html += `<p class="text-slate-800 font-medium leading-snug">${esc(s.headline)}</p>`;
        if (s.key_findings?.length) html += heading('Key findings') + list(s.key_findings);
        if (s.themes?.length) {
            html += heading('Recurring themes') + '<div class="space-y-2">' + s.themes.map(t => `
                <div class="p-3 rounded-md bg-slate-50 border border-slate-100">
                    <p class="text-xs font-semibold text-slate-700">${esc(t.theme)}${Number.isFinite(+t.count) && t.count !== null ? ` <span class="font-mono text-slate-400 font-normal">· ${esc(t.count)}</span>` : ''}</p>
                    ${t.detail ? `<p class="text-xs text-slate-500 mt-0.5">${esc(t.detail)}</p>` : ''}
                    ${(t.examples || []).length ? `<p class="text-[11px] text-slate-400 mt-1 italic">${t.examples.map(esc).join(' · ')}</p>` : ''}
                </div>`).join('') + '</div>';
        }
        if (s.hospitals_of_concern?.length) {
            html += heading('Hospitals of concern') + '<ul class="space-y-1.5">' + s.hospitals_of_concern.map(h =>
                `<li class="text-xs"><span class="font-semibold text-red-600">${esc(h.hospital)}</span> <span class="text-slate-500">${esc(h.reason)}</span></li>`).join('') + '</ul>';
        }
        if (s.recommended_actions?.length) html += heading('Recommended actions') + list(s.recommended_actions);

        const when = d.generated_at ? new Date(d.generated_at).toLocaleString('en-IN', {dateStyle: 'medium', timeStyle: 'short'}) : '';
        html += `<p class="text-[11px] text-slate-400 mt-5 pt-3 border-t border-slate-100">
            Based on ${d.used < d.count ? `${d.used} of ${d.count} audits (the rest had no remarks${d.used >= 500 ? ' or were older' : ''})` : `all ${d.count} audits`} · generated ${esc(when)}${d.cached ? ' (saved copy)' : ''}</p>`;
        body.innerHTML = html;
    }

    async function generate(card, fresh) {
        const btn = card.querySelector('[data-action="generate"]');
        const body = card.querySelector('.ai-body');
        btn.disabled = true;
        btn.querySelector('span').textContent = 'Analysing…';
        body.innerHTML = '<div class="space-y-2 animate-pulse"><div class="h-3 bg-slate-100 rounded w-5/6"></div><div class="h-3 bg-slate-100 rounded w-4/6"></div><div class="h-3 bg-slate-100 rounded w-3/6"></div></div><p class="text-xs text-slate-400 mt-3">This can take up to a minute.</p>';
        try {
            const q = new URLSearchParams({...params, type: card.dataset.type, ...(fresh ? {fresh: 1} : {})});
            const res = await fetch(`${url}?${q}`, {headers: {'Accept': 'application/json'}});
            const d = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(d.error || d.message || `Request failed (${res.status})`);
            render(card, d);
            btn.querySelector('span').textContent = 'Regenerate';
            btn.dataset.done = '1';
        } catch (e) {
            body.innerHTML = `<p class="text-xs text-red-600"><i class="fa-solid fa-circle-exclamation mr-1"></i>${esc(e.message)}</p>`;
            btn.querySelector('span').textContent = 'Try again';
        } finally {
            btn.disabled = false;
        }
    }

    root.querySelectorAll('.ai-card').forEach(card =>
        card.querySelector('[data-action="generate"]').addEventListener('click', e =>
            generate(card, e.currentTarget.dataset.done === '1')));
})();
</script>
