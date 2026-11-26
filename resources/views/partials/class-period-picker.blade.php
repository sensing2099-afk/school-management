{{-- Expects: $classrooms, $classroom, optional $periods/$period/$periodName --}}
<form method="GET" class="filters d-flex flex-wrap gap-2 align-items-end no-print">
    <div>
        <label class="form-label small mb-0">ថ្នាក់</label>
        <select name="classroom_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach($classrooms as $c)
                <option value="{{ $c->id }}" @selected($classroom?->id === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    @isset($periods)
        <div>
            <label class="form-label small mb-0">{{ $periodLabel ?? 'ខែ' }}</label>
            <select name="{{ $periodName ?? 'period' }}" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($periods as $k => $label)
                    <option value="{{ $k }}" @selected((string) $period === (string) $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endisset
</form>
