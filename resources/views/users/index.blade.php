@extends('layouts.app')
@section('title', 'គណនីអ្នកប្រើ')
@section('content')
<div class="page-head"><h1 class="page-title">គណនីអ្នកប្រើប្រាស់</h1><a href="{{ route('users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> បង្កើតគណនី</a></div>
<form class="filters d-flex gap-2 mb-2 flex-wrap" method="GET">
    <input name="q" value="{{ request('q') }}" placeholder="ស្វែងរក" class="form-control form-control-sm" style="width:200px">
    <select name="role" class="form-select form-select-sm" style="width:auto"><option value="">តួនាទីទាំងអស់</option>@foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>@endforeach</select>
    @if(auth()->user()->isSuperAdmin())<select name="school" class="form-select form-select-sm" style="width:auto"><option value="">សាលាទាំងអស់</option>@foreach($schools as $s)<option value="{{ $s->id }}" @selected(request('school') == $s->id)>{{ $s->name }}</option>@endforeach</select>@endif
    <button class="btn btn-sm btn-primary">ស្វែងរក</button>
</form>
<div class="card"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>ឈ្មោះ</th><th>Username</th><th>តួនាទី</th><th>សាលា</th><th>ស្ថានភាព</th><th>ចូលចុងក្រោយ</th><th></th></tr></thead>
    <tbody>@foreach($users as $u)
        <tr><td class="fw-semibold">{{ $u->name }}</td><td><code>{{ $u->username }}</code></td><td>{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</td><td class="small">{{ $u->school?->name ?? '— ទាំងអស់ —' }}</td>
            <td><span class="badge {{ ['active' => 'text-bg-success', 'inactive' => 'text-bg-secondary', 'suspended' => 'text-bg-danger'][$u->status] }}">{{ \App\Models\User::STATUSES[$u->status] }}</span></td>
            <td class="small">{{ $u->last_login_at?->diffForHumans() ?? '—' }}</td>
            <td class="text-nowrap">
                @if($u->id !== auth()->id())
                <div class="dropdown d-inline"><button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">ស្ថានភាព</button><ul class="dropdown-menu">
                    @foreach(\App\Models\User::STATUSES as $k => $v)<li><form method="POST" action="{{ route('users.status', $u) }}">@csrf<input type="hidden" name="status" value="{{ $k }}"><button class="dropdown-item">{{ $v }}</button></form></li>@endforeach</ul></div>
                <form method="POST" action="{{ route('users.reset', $u) }}" class="d-inline" data-confirm="កំណត់ពាក្យសម្ងាត់ថ្មីឱ្យ {{ $u->username }}?">@csrf<button class="btn btn-sm btn-light" title="កំណត់ពាក្យសម្ងាត់ថ្មី"><i class="bi bi-key"></i></button></form>
                @endif
                <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                @if($u->id !== auth()->id())<form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline" data-confirm="លុបគណនី {{ $u->username }}?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endif
            </td></tr>
    @endforeach</tbody>
</table></div>
<div class="mt-2">{{ $users->links() }}</div>
@endsection
