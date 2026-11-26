@if(session('ok'))
    <div class="alert alert-success alert-dismissible fade show no-print"><i class="bi bi-check-circle"></i> {{ session('ok') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('import_errors'))
    <div class="alert alert-warning no-print"><ul class="mb-0 small">@foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
@if($errors->any())
    <div class="alert alert-danger no-print"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
