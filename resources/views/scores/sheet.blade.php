@extends('layouts.app')
@section('title', $type === 'month' ? 'ស្រង់ពិន្ទុប្រចាំខែ' : 'ស្រង់ពិន្ទុឆមាស')
@section('content')
<div class="page-head">
    <div>
        <h1 class="page-title">{{ $type === 'month' ? 'តារាងស្រង់ពិន្ទុប្រចាំខែ' : 'តារាងស្រង់ពិន្ទុឆមាស' }} {{ $periods[$period] }}</h1>
        @if($classroom)<div class="text-muted small">{{ $classroom->name }} · សិស្សសរុប {{ km($enrollments->count()) }} នាក់ · ស្រី {{ km($enrollments->where('student.gender', 'ស្រី')->count()) }} នាក់ · ពិន្ទុអតិបរមា {{ $cfg['max'] }} · ជាប់ពី {{ $cfg['pass_mark'] }}</div>@endif
    </div>
    @if($classroom)
    <div class="d-flex gap-2 no-print">
        <span class="save-state align-self-center" id="saveState"></span>
        @unless($readonly)<button class="btn btn-primary btn-sm" id="saveBtn"><i class="bi bi-save"></i> រក្សាទុក</button>@endunless
        <a class="btn btn-outline-primary btn-sm" target="_blank" href="{{ route('scores.sheet', [$type, 'classroom_id' => $classroom->id, 'period' => $period, 'print' => 1]) }}"><i class="bi bi-printer"></i> បោះពុម្ព</a>
        <a class="btn btn-outline-success btn-sm" href="{{ route('scores.export', [$type, 'classroom_id' => $classroom->id, 'period' => $period]) }}"><i class="bi bi-file-earmark-excel"></i> Excel</a>
    </div>
    @endif
</div>

<div class="d-flex flex-wrap gap-3 align-items-end mb-2">
    @include('partials.class-period-picker', ['periodLabel' => $type === 'month' ? 'ខែ' : 'ឆមាស'])
    @if($classroom)
    <form method="GET" class="no-print">
        <input type="hidden" name="classroom_id" value="{{ $classroom->id }}"><input type="hidden" name="period" value="{{ $period }}">
        <label class="form-label small mb-0">មុខវិជ្ជា</label>
        <select name="subject_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">គ្រប់មុខវិជ្ជា</option>
            @foreach($subjects as $s)<option value="{{ $s->id }}" @selected($subjectFilter == $s->id)>{{ $s->name }}</option>@endforeach
        </select>
    </form>
    @endif
</div>

@if(!$classroom)
    <div class="alert alert-info">មិនមានថ្នាក់ដែលអ្នកអាចចូលប្រើបានទេ។</div>
@elseif($subjects->isEmpty())
    <div class="alert alert-warning">មិនទាន់មានមុខវិជ្ជា។ <a href="{{ route('subjects.index') }}">បន្ថែមមុខវិជ្ជា</a></div>
@else
@php $shown = $subjectFilter ? $subjects->where('id', (int) $subjectFilter) : $subjects; @endphp
<div class="grid-wrap">
<table class="grid" id="scoreGrid">
    <thead>
        <tr>
            <th class="sticky-col" rowspan="2">ល.រ</th>
            <th class="sticky-col-2" rowspan="2">គោត្តនាម នាម</th>
            <th rowspan="2">ភេទ</th>
            @foreach($shown->groupBy(fn ($s) => $s->group_name ?: $s->name) as $group => $items)
                <th colspan="{{ $items->count() }}">{{ $items->count() > 1 ? $group : '' }}</th>
            @endforeach
            <th colspan="5">លទ្ធផល</th>
        </tr>
        <tr>
            @foreach($shown as $s)<th class="vertical" title="អតិបរមា {{ $s->max_score }} · មេគុណ {{ $s->coefficient }}">{{ $s->name }}</th>@endforeach
            <th>ពិន្ទុសរុប</th><th>មធ្យមភាគ</th><th>ចំ.ថ្នាក់</th><th>និទ្ទេស</th><th>លទ្ធផល</th>
        </tr>
    </thead>
    <tbody>
    @foreach($enrollments as $i => $e)
        @php $r = $results[$e->id]; @endphp
        <tr data-e="{{ $e->id }}">
            <td class="sticky-col text-center">{{ km($i + 1) }}</td>
            <td class="sticky-col-2">{{ $e->student->full_name }}</td>
            <td class="text-center">{{ $e->student->gender === 'ស្រី' ? 'ស' : 'ប' }}</td>
            @foreach($shown as $s)
                <td><input class="cell" inputmode="decimal" data-s="{{ $s->id }}" data-max="{{ $s->max_score }}" value="{{ isset($scores[$e->id][$s->id]) ? rtrim(rtrim(number_format($scores[$e->id][$s->id], 2, '.', ''), '0'), '.') : '' }}" @disabled($readonly)></td>
            @endforeach
            <td class="res" data-k="total">{{ $r['total'] ?? 'គ្មាន' }}</td>
            <td class="res" data-k="average">{{ avg_fmt($r['average']) }}</td>
            <td class="res" data-k="rank">{{ $r['rank'] ? km($r['rank']) : '' }}</td>
            <td class="res" data-k="grade">{{ $r['grade'] }}</td>
            <td class="res" data-k="passed">@if($r['passed'] !== null)<span class="{{ $r['passed'] ? 'pass' : 'fail' }}">{{ $r['passed'] ? 'ជាប់' : 'ធ្លាក់' }}</span>@endif</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
<p class="small text-muted mt-2 no-print"><i class="bi bi-info-circle"></i> វាយពិន្ទុ រួចចុច Enter ដើម្បីចុះក្រោម ឬប្រើព្រួញ ↑↓←→។ ប្រព័ន្ធរក្សាទុកដោយស្វ័យប្រវត្តិ ២ វិនាទីក្រោយការកែប្រែ។ មធ្យមភាគ ចំណាត់ថ្នាក់ និងនិទ្ទេស គណនាដោយម៉ាស៊ីនមេ (server) តាមរូបមន្តដូច Excel។</p>
@endif
@endsection

@if($classroom && !$readonly)
@push('scripts')
<script>
(() => {
    const grid = document.getElementById('scoreGrid'); if (!grid) return;
    const state = document.getElementById('saveState');
    const km = n => String(n).replace(/\d/g, d => '០១២៣៤៥៦៧៨៩'[d]);
    let pending = {}, timer = null, saving = false;

    grid.addEventListener('input', e => {
        const el = e.target; if (!el.classList.contains('cell')) return;
        const v = el.value.trim().replace(',', '.'), max = parseFloat(el.dataset.max);
        const bad = v !== '' && (isNaN(v) || +v < 0 || +v > max);
        el.classList.toggle('invalid', bad);
        el.title = bad ? `ពិន្ទុត្រូវនៅចន្លោះ 0 ដល់ ${max}` : '';
        if (bad) return;
        el.classList.add('dirty');
        const eid = el.closest('tr').dataset.e;
        (pending[eid] ??= {})[el.dataset.s] = v;
        state.textContent = 'មិនទាន់រក្សាទុក…';
        clearTimeout(timer); timer = setTimeout(save, 2000);
    });

    // Keyboard navigation like Excel
    grid.addEventListener('keydown', e => {
        const el = e.target; if (!el.classList.contains('cell')) return;
        const td = el.closest('td'), tr = td.parentElement, idx = [...tr.children].indexOf(td);
        let target = null;
        if (e.key === 'Enter' || e.key === 'ArrowDown') target = tr.nextElementSibling?.children[idx];
        else if (e.key === 'ArrowUp') target = tr.previousElementSibling?.children[idx];
        else if (e.key === 'ArrowRight' && el.selectionStart === el.value.length) target = td.nextElementSibling;
        else if (e.key === 'ArrowLeft' && el.selectionStart === 0) target = td.previousElementSibling;
        const input = target?.querySelector('input.cell');
        if (input) { e.preventDefault(); input.focus(); input.select(); }
    });

    async function save() {
        if (saving || !Object.keys(pending).length) return;
        saving = true; const body = pending; pending = {};
        state.textContent = 'កំពុងរក្សាទុក…';
        try {
            const res = await postJson(@json(route('scores.save', $type)), {classroom_id: {{ $classroom->id }}, period: @json($period), scores: body});
            grid.querySelectorAll('input.dirty').forEach(i => i.classList.remove('dirty'));
            Object.entries(res.errors || {}).forEach(([k, msg]) => { const [eid, sid] = k.split('.'); const i = grid.querySelector(`tr[data-e="${eid}"] input[data-s="${sid}"]`); if (i) { i.classList.add('invalid'); i.title = msg; } });
            Object.entries(res.results).forEach(([eid, r]) => {
                const tr = grid.querySelector(`tr[data-e="${eid}"]`); if (!tr) return;
                tr.querySelector('[data-k=total]').textContent = r.total ?? 'គ្មាន';
                tr.querySelector('[data-k=average]').textContent = r.average === null ? 'គ្មាន' : r.average.toFixed(2);
                tr.querySelector('[data-k=rank]').textContent = r.rank ? km(r.rank) : '';
                tr.querySelector('[data-k=grade]').textContent = r.grade ?? '';
                tr.querySelector('[data-k=passed]').innerHTML = r.passed === null ? '' : `<span class="${r.passed ? 'pass' : 'fail'}">${r.passed ? 'ជាប់' : 'ធ្លាក់'}</span>`;
            });
            state.textContent = 'បានរក្សាទុក ' + new Date().toLocaleTimeString();
        } catch (err) {
            Object.entries(body).forEach(([e, s]) => Object.assign(pending[e] ??= {}, s));
            state.textContent = '⚠ រក្សាទុកមិនបាន: ' + err.message;
        } finally { saving = false; if (Object.keys(pending).length) timer = setTimeout(save, 2000); }
    }
    document.getElementById('saveBtn')?.addEventListener('click', () => { clearTimeout(timer); save(); });
    window.addEventListener('beforeunload', e => { if (Object.keys(pending).length) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
@endpush
@endif
