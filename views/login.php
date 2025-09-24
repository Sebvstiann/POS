<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema POS</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login">
<div class="login-wrap">
    <div class="login-card">
        <div class="login-logo">⚡</div>
        <div class="login-title">Sistema POS</div>
        <div class="login-sub">Ingresa tu correo y contraseña</div>
        <?php if (isset($message)): ?>
            <p class="message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <form action="?action=login" method="post">
            <div class="form-row">
                <label for="email">Correo electrónico</label>
                <input class="input-dark" type="email" id="email" name="email" placeholder="Ingresa tu correo" required>
            </div>
            <div class="form-row">
                <label for="password">Contraseña</label>
                <input class="input-dark" type="password" id="password" name="password" placeholder="Ingresa tu contraseña" required>
            </div>
            <button class="btn-dark" type="submit">Ingresar</button>
        </form>
    </div>
</div>
</body>
</html>
