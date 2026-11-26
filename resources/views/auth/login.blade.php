<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ចូលប្រព័ន្ធ</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-bg">
<div class="login-card">
    <div class="text-center mb-3">
        <div class="mx-auto mb-2" style="width:56px;height:56px;border-radius:12px;background:#c9a227;display:grid;place-items:center;font-size:1.6rem;font-weight:700">ស</div>
        <h1 class="moul h5 mb-1" style="color:#1f4e79">ប្រព័ន្ធគ្រប់គ្រងសាលាបឋមសិក្សា</h1>
        <div class="text-muted small">សូមចូលប្រើដោយគណនីរបស់អ្នក</div>
    </div>
    @include('partials.flash')
    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">ឈ្មោះអ្នកប្រើ ឬអ៊ីមែល</label>
            <input name="username" value="{{ old('username') }}" class="form-control form-control-lg" required autofocus autocomplete="username">
        </div>
        <div class="mb-3">
            <label class="form-label">ពាក្យសម្ងាត់</label>
            <input type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password">
        </div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="rem"><label class="form-check-label" for="rem">ចងចាំខ្ញុំ</label></div>
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right"></i> ចូលប្រព័ន្ធ</button>
    </form>
    @if(config('app.demo'))
        <div class="mt-4 small">
            <div class="fw-bold mb-1"><i class="bi bi-info-circle"></i> គណនីសាកល្បង (ពាក្យសម្ងាត់: <code>{{ \Database\Seeders\DemoSeeder::PASSWORD }}</code>)</div>
            <table class="table table-sm mb-1">
                @foreach(['superadmin' => 'Super Admin', 'principal' => 'នាយកសាលា', 'teacher6' => 'គ្រូថ្នាក់ទី៦ក', 'teacher5' => 'គ្រូថ្នាក់ទី៥ក', 'viewer' => 'មាតាបិតា/អ្នកមើល'] as $u => $r)
                    <tr><td><a href="#" onclick="document.querySelector('[name=username]').value='{{ $u }}';document.querySelector('[name=password]').value='{{ \Database\Seeders\DemoSeeder::PASSWORD }}';return false;"><code>{{ $u }}</code></a></td><td>{{ $r }}</td></tr>
                @endforeach
            </table>
            <div class="text-muted">ទិន្នន័យទាំងអស់ជាឈ្មោះប្រឌិត ហើយត្រូវបានកំណត់ឡើងវិញដោយស្វ័យប្រវត្តិ។</div>
        </div>
    @endif
</div>
</body>
</html>
