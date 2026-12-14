{{-- "Save as draft" for an audit form. Answers only — photos and attachments are not kept.
     Include INSIDE the <form>, e.g. just before </form>:
       @include('dmo.audits._draft', ['form' => 'medical', 'key' => $audit->id, 'formId' => 'medicalAuditForm',
                                      'repeaters' => ['members' => '#btn-add-member']])
     A draft is restored automatically when the form is opened again (unless the page is showing
     validation errors, where the browser's own values win). The draft is deleted on final submit. --}}
@php
    $draftKey   = (string) ($key ?? 'new');
    $draft      = \App\Models\AuditDraft::mine($form, $draftKey);
    $restore    = $draft && ! $errors->any() && ! session()->hasOldInput();
    $repeaters  = $repeaters ?? [];
@endphp

<div id="draft-banner" class="draft-ui mb-5 {{ $draft ? '' : 'hidden' }}"
     style="display:{{ $draft ? 'flex' : 'none' }};align-items:center;gap:.75rem;flex-wrap:wrap;padding:.85rem 1rem;border-radius:.9rem;border:1px solid #fde68a;background:#fffbeb;font-size:.85rem;color:#92400e;">
    <i class="fas fa-file-pen"></i>
    <span id="draft-banner-text">
        @if ($draft)
            Draft saved on <strong>{{ $draft->updated_at->format('d M Y, h:i A') }}</strong>{{ $restore ? ' — your answers have been restored.' : '.' }}
            Photos and attachments are not kept in drafts; add them before submitting.
        @endif
    </span>
    <button type="button" id="draft-discard" style="margin-left:auto;font-weight:600;text-decoration:underline;color:#b45309;background:none;border:0;cursor:pointer;">Discard draft</button>
</div>

<div id="draft-actions" class="draft-ui" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
    <button type="button" id="draft-save"
            style="display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:.75rem;border:2px solid #f59e0b;background:#fff;color:#b45309;font-weight:700;font-size:.875rem;cursor:pointer;">
        <i class="fas fa-floppy-disk"></i> <span>Save as draft</span>
    </button>
    <span id="draft-status" style="font-size:.75rem;color:#64748b;">Your answers are also auto-saved every 30 seconds.</span>
</div>

<script>
(function () {
    const form = document.getElementById(@json($formId));
    if (!form) return;
    const saveUrl   = @json(route('dmo.drafts.save', [$form, $draftKey]));
    const deleteUrl = @json(route('dmo.drafts.destroy', [$form, $draftKey]));
    const saved     = @json($restore ? $draft->data : null);
    const repeaters = @json($repeaters);
    const token     = (form.querySelector('input[name="_token"]') || {}).value
                   || (document.querySelector('meta[name="csrf-token"]') || {}).content;

    // Put the banner at the top of the form and the button next to the Submit button
    const banner = document.getElementById('draft-banner');
    form.insertBefore(banner, form.firstElementChild);
    const actions = document.getElementById('draft-actions');
    const submitBtn = [...form.querySelectorAll('button[type="submit"], input[type="submit"]')].pop();
    if (submitBtn && submitBtn.parentElement) submitBtn.parentElement.insertBefore(actions, submitBtn);

    // Never kept: files, hidden values (photo / AI / GPS results), tokens, file-name rows, GPS stamps
    const skip = el => !el.name || ['file', 'hidden', 'submit', 'button', 'reset', 'password'].includes(el.type)
        || /^(_token|_method|attachments\[|additional_file|authority_photo|submit_)/.test(el.name);

    function collect() {
        const data = {};
        for (const el of form.elements) {
            if (skip(el)) continue;
            if (el.type === 'radio') { if (el.checked) data[el.name] = el.value; continue; }
            if (el.type === 'checkbox') {
                if (el.name.endsWith('[]')) { (data[el.name] = data[el.name] || []); if (el.checked) data[el.name].push(el.value); }
                else if (el.checked) data[el.name] = el.value;
                continue;
            }
            if (el.tagName === 'SELECT' && el.multiple) { data[el.name] = [...el.selectedOptions].map(o => o.value); continue; }
            if (String(el.value).trim() !== '') data[el.name] = el.value;
        }
        return data;
    }

    function fire(el) {
        el.dispatchEvent(new Event('input',  { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function setField(name, value) {
        const els = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
        if (!els.length) return false;
        els.forEach(el => {
            if (el.type === 'radio')         { if (el.value === String(value)) { el.checked = true; fire(el); } }
            else if (el.type === 'checkbox') { el.checked = Array.isArray(value) ? value.includes(el.value) : el.value === String(value); fire(el); }
            else if (el.tagName === 'SELECT' && el.multiple) { [...el.options].forEach(o => o.selected = [].concat(value).includes(o.value)); fire(el); }
            else { el.value = value; fire(el); if (el.tomselect) el.tomselect.setValue(value, true); }
        });
        return true;
    }

    function restore(data) {
        // Repeating rows (e.g. family members): add rows, then map saved indexes to the new rows
        Object.entries(repeaters).forEach(([prefix, addSelector]) => {
            const re = new RegExp('^' + prefix + '\\[(\\d+)\\]\\[');
            const savedIdx = [...new Set(Object.keys(data).map(k => (k.match(re) || [])[1]).filter(Boolean))].sort((a, b) => a - b);
            const addBtn = document.querySelector(addSelector);
            if (!addBtn || !savedIdx.length) return;
            const present = () => new Set([...form.elements].map(e => (e.name.match(re) || [])[1]).filter(Boolean));
            savedIdx.forEach(oldIdx => {
                const before = present(); addBtn.click();
                const newIdx = [...present()].find(i => !before.has(i));
                if (newIdx === undefined) return;
                Object.keys(data).filter(k => k.startsWith(`${prefix}[${oldIdx}][`)).forEach(k => {
                    const v = data[k]; delete data[k]; data[k.replace(`${prefix}[${oldIdx}][`, `${prefix}[${newIdx}][`)] = v;
                });
            });
        });
        Object.entries(data).forEach(([name, value]) => setField(name, value));
        // Forms that switch sections from a label click (e.g. Surgical / Medical) need a nudge
        const tt = form.querySelector('input[name="treatment_type"]:checked');
        if (tt && typeof window.selectTT === 'function') window.selectTT(tt.value);
        window.dispatchEvent(new CustomEvent('draft:restored', { detail: data }));
    }

    if (saved) {
        // run after the page's own scripts have attached their show/hide handlers
        const go = () => setTimeout(() => restore(Object.assign({}, saved)), 0);
        document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', go) : go();
    }

    const status  = document.getElementById('draft-status');
    const saveBtn = document.getElementById('draft-save');
    const AUTO_SAVE_MS = 30000;     // auto-save every 30 s while there are unsaved changes
    let dirty = false, saving = false, stopped = false;

    function showSaved(savedAt, auto) {
        status.style.color = '#047857';
        status.textContent = (auto ? 'Draft auto-saved at ' : 'Draft saved at ') + savedAt + '. Photos/attachments are not saved in drafts.';
        banner.style.display = 'flex';
        document.getElementById('draft-banner-text').innerHTML = 'Draft saved on <strong>' + savedAt + '</strong>. Photos and attachments are not kept in drafts; add them before submitting.';
    }

    // auto = background save (quiet unless it fails); leaving = page is closing (keepalive request)
    async function save({ auto = false, leaving = false } = {}) {
        if (stopped || (saving && !leaving)) return;
        const data = collect();
        if (auto && !Object.keys(data).length) return;           // nothing filled in yet
        saving = true; dirty = false;
        if (!auto) { saveBtn.disabled = true; saveBtn.querySelector('span').textContent = 'Saving…'; status.textContent = ''; }
        try {
            const res = await fetch(saveUrl, {
                method: 'POST', keepalive: leaving,
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ data }),
            });
            if (leaving) return;
            if (res.status === 419) throw new Error('Your session expired. Reload the page and log in again — your last answers may not be saved.');
            if (!res.ok) throw new Error('Could not save the draft (error ' + res.status + ').');
            const d = await res.json();
            showSaved(d.saved_at, auto);
        } catch (e) {
            dirty = true;                                         // try again on the next tick
            if (!leaving) { status.style.color = '#be123c'; status.textContent = (auto ? 'Auto-save failed: ' : '') + e.message; }
        } finally {
            saving = false;
            if (!auto && !leaving) { saveBtn.disabled = false; saveBtn.querySelector('span').textContent = 'Save as draft'; }
        }
    }

    saveBtn.addEventListener('click', () => save());

    // ── Auto-save ──
    const markDirty = e => { if (e.target && e.target.name && !skip(e.target)) dirty = true; };
    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);
    window.addEventListener('draft:restored', () => { dirty = false; });   // restoring is not a change
    setInterval(() => { if (dirty && !document.hidden) save({ auto: true }); }, AUTO_SAVE_MS);
    const flush = () => { if (dirty) save({ auto: true, leaving: true }); };
    document.addEventListener('visibilitychange', () => { if (document.hidden) flush(); });
    window.addEventListener('pagehide', flush);

    // Stop auto-saving once the form is really being submitted (runs after the form's own checks),
    // so a draft is never re-created after the audit has been saved.
    document.addEventListener('submit', e => { if (e.target === form && !e.defaultPrevented) stopped = true; });

    document.getElementById('draft-discard').addEventListener('click', async () => {
        if (!window.confirm('Discard the saved draft? The form will be cleared.')) return;
        stopped = true;
        await fetch(deleteUrl, { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token } });
        window.location.reload();
    });
})();
</script>
