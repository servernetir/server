<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>ورود به میز پذیرش | سرورنت</title>
  <link rel="stylesheet" href="{{ asset_ver('assets/css/reception-desk.css') }}">
</head>
<body class="gate-page">
  <main class="panel gate-card">
    <span class="brand">SERVERNET</span>
    <h1>میز پذیرش تلفنی سرورنت</h1>
    <form method="post" class="note" action="{{ route('reception.gate') }}">
      @csrf
      <label for="desk-pin">رمز میز پذیرش</label>
      <input id="desk-pin" name="pin" type="password" dir="ltr" inputmode="numeric" minlength="6" maxlength="12" required autofocus autocomplete="off">
      @error('pin')<p role="alert" class="notice warn">{{ $message }}</p>@enderror
      <button class="primary-button" type="submit">ورود به میز منشی</button>
    </form>
  </main>
</body>
</html>
