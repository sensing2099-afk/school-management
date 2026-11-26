@extends('layouts.app')
@section('title', 'កំណត់ហេតុសកម្មភាព')
@section('content')
<div class="page-head"><h1 class="page-title">កំណត់ហេតុសកម្មភាពអ្នកប្រើ</h1></div>
<form class="filters d-flex gap-2 mb-2" method="GET"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:260px" placeholder="ស្វែងរក"><button class="btn btn-sm btn-primary">ស្វែងរក</button></form>
<div class="card"><table class="table table-sm table-striped mb-0"><thead><tr><th>ពេលវេលា</th><th>អ្នកប្រើ</th><th>សកម្មភាព</th><th>ពិពណ៌នា</th><th>IP</th></tr></thead><tbody>
@foreach($logs as $l)<tr><td class="small text-nowrap">{{ \Illuminate\Support\Carbon::parse($l->created_at)->format('d-m-Y H:i') }}</td><td>{{ $l->user?->name ?? '—' }}</td><td><code class="small">{{ $l->action }}</code></td><td>{{ $l->description }}</td><td class="small">{{ $l->ip }}</td></tr>@endforeach
</tbody></table></div>
<div class="mt-2">{{ $logs->links() }}</div>
@endsection
