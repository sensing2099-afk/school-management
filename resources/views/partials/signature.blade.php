@php $sch = $classroom->school ?? \App\Support\Context::school(); @endphp
<div class="signature">
    <div>
        បានឃើញ និងឯកភាព<br>ថ្ងៃ............ខែ.........ឆ្នាំ.........<br>
        <span class="moul">{{ $sch->principal_title ?? 'នាយកសាលា' }}</span><br><br><br>{{ $sch->principal_name }}
    </div>
    <div>
        ថ្ងៃ............ខែ.........ឆ្នាំ.........<br>ធ្វើនៅ.................................<br>
        <span class="moul">គ្រូបន្ទុកថ្នាក់</span><br><br><br>{{ $classroom->homeroomTeacher?->full_name }}
    </div>
</div>
