{{-- ក្បាលលិខិតផ្លូវការ (print header) — expects $classroom --}}
@php $sch = $classroom->school ?? \App\Support\Context::school(); @endphp
<div class="d-flex justify-content-between align-items-start mb-2">
    <div class="doc-left">
        {{ $sch->office_name }}<br>{{ $sch->name }}<br>{{ $classroom->name ?? '' }}
    </div>
    <div class="doc-head">
        <div class="kingdom">ព្រះរាជាណាចក្រកម្ពុជា</div>
        <div class="kingdom">ជាតិ សាសនា ព្រះមហាក្សត្រ</div>
        <div class="flourish">✥✥✥</div>
    </div>
    <div style="width:22%"></div>
</div>
