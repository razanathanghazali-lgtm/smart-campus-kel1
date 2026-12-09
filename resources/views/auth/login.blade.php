<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — Smart Campus</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="content" style="max-width:420px;margin:48px auto">
    <div class="card">
        <h1>Smart Campus</h1>
        <p class="muted">Gunakan akun yang terdaftar di kampus.</p>

        @if ($errors->any())
            <div class="flash error" role="alert">Email atau password salah.</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       placeholder="nama@kampus.ac.id" required autocomplete="username"
                       aria-describedby="email-error" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                <span class="error" id="email-error">{{ $errors->first('email') }}</span>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
                <label class="row" style="font-weight:400;font-size:14px">
                    <input type="checkbox" id="show-password" value="1" style="width:auto"> Tampilkan
                </label>
            </div>
            <button class="btn block" type="submit">Masuk</button>
        </form>
        <p>Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </div>
</main>
<script src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
<script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}" defer></script>
<script src="{{ asset('js/gsap-animations.js') }}" defer></script>
<script>
document.getElementById('show-password')?.addEventListener('change', function(){
    document.getElementById('password').type = this.checked ? 'text' : 'password';
});
</script>
</body>
</html>
