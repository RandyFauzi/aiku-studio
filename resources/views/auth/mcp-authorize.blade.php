<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Izinkan akses ke AIKU Studio</title>
    <style>
        body { font: 1rem/1.5 system-ui, sans-serif; margin: 3rem auto; max-width: 32rem; padding: 0 1rem; }
        form { display: inline-block; margin: 0 .5rem .5rem 0; }
        button { font: inherit; padding: .45rem .9rem; cursor: pointer; }
    </style>
</head>
<body>
<main>
    <h1>Hubungkan {{ $client->name }} ke AIKU Studio</h1>
    <p>{{ $user->name }}, izinkan klien ini membaca data sesuai izin akun Anda?</p>
    <form method="post" action="{{ route('passport.authorizations.approve', [], false) }}">
        @csrf
        <input type="hidden" name="auth_token" value="{{ $authToken }}">
        <button type="submit">Izinkan akses baca</button>
    </form>
    <form method="post" action="{{ route('passport.authorizations.deny', [], false) }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="auth_token" value="{{ $authToken }}">
        <button type="submit">Tolak</button>
    </form>
</main>
</body>
</html>
