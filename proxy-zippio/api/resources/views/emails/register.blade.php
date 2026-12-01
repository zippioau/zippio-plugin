<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Подтверждение регистрации</title>
</head>
<body>
<p>Здравствуйте {{ $lastname }} {{ $firstname }}!<br>
Вы зарегистрировались на сайте {{ $appName }}.<br>
<p><a href="{{ $url }}" target="_blank" rel="noopener">Нажмите здесь, чтобы активировать ваш аккаунт</a></p>
<hr>
<p>Если вы не регистрировались на {{ $appName }}, просто игнорируйте это письмо.</p>
</body>
</html>