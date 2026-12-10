<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Tu código de acceso</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; max-width: 520px; margin: 0 auto;">
    <h2>Tu código de acceso</h2>

    <p>Hola {{ $nombre }}, usa este código para entrar a tu cuenta.</p>

    <p style="font-size: 32px; font-weight: bold; letter-spacing: 6px; margin: 24px 0;">{{ $codigo }}</p>

    <p>El código vence en 5 minutos y solo sirve una vez. Si no lo pediste, ignora este correo.</p>

    <p style="font-size: 13px; color: #666;">CeibaGo</p>
</body>
</html>
