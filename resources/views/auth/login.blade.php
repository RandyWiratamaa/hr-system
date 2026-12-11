<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Absensi RS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
    <style>
        body{min-height:100vh;background:linear-gradient(135deg,#edf3ff 0%,#f7f9fc 55%,#e6eefb 100%);color:#172b4d;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        .login-shell{min-height:100vh;display:grid;place-items:center;padding:24px}
        .login-card{width:min(100%,440px);padding:36px;border:1px solid #e8edf5;border-radius:22px;background:#fff;box-shadow:0 20px 55px rgba(31,53,88,.1)}
        .brand-mark{display:grid;place-items:center;width:44px;height:44px;border-radius:14px;background:#3563e9;color:#fff;font-size:1.2rem;font-weight:750}
        .login-card h1{font-size:1.55rem;font-weight:750;letter-spacing:-.03em}
        .login-card .form-label{font-size:.87rem;font-weight:650;color:#354963}
        .login-card .form-control{min-height:46px;border-color:#dfe6f0}
        .login-card .form-control:focus{border-color:#7c99ef;box-shadow:0 0 0 .2rem rgba(53,99,233,.13)}
        .login-card .btn-primary{min-height:46px;background:#3563e9;border-color:#3563e9;font-weight:650}
        @media(max-width:480px){.login-card{padding:27px 22px}}
    </style>
</head>
<body>
<main class="login-shell">
    <section class="login-card" aria-labelledby="login-title">
        <div class="brand-mark mb-4" aria-hidden="true">A</div>
        <p class="text-uppercase text-secondary small fw-semibold mb-2">Sistem Absensi</p>
        <h1 id="login-title" class="mb-2">Masuk ke akun Anda</h1>
        <p class="text-secondary mb-4">Gunakan email dan kata sandi yang diberikan oleh Super User.</p>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="username" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Kata sandi</label>
                <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
            </div>
            <div class="form-check mb-4">
                <input id="remember" type="checkbox" name="remember" value="1" class="form-check-input">
                <label for="remember" class="form-check-label text-secondary small">Ingat saya</label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Masuk</button>
        </form>
    </section>
</main>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    toastr.options = { closeButton: true, progressBar: true, escapeHtml: true, positionClass: 'toast-top-right', timeOut: 5500 };
    @if($errors->any())
        toastr.error(@json($errors->all()).join(' • '), 'Gagal masuk');
    @endif
</script>
</body>
</html>
