<?php
session_start();
if(isset($_SESSION['rol'])){
    if($_SESSION['rol'] === 'admin'){
        header("Location: admin_dashboard.php");
        exit;
    } elseif($_SESSION['rol'] === 'empleado'){
        header("Location: empleado_dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Hotel GrandPalace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { 
            font-family: 'Inter', Arial, sans-serif;
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
        }
        .login-container {
            display: flex;
            max-width: 900px;
            width: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .login-left {
            flex: 1;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-right {
            flex: 1;
            padding: 50px;
        }
        .hotel-logo {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        .feature-list {
            list-style: none;
            padding: 0;
            margin-top: 30px;
        }
        .feature-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        .feature-list i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        .form-control {
            padding: 12px 15px;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #2a5298;
            font-weight: 700;
        }
        .password-container {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            background: none;
            border: none;
        }
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                max-width: 400px;
            }
            .login-left, .login-right {
                padding: 30px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Side - Welcome Message -->
        <div class="login-left">
            <div class="hotel-logo">
                <i class="bi bi-building"></i>
            </div>
            <h1>Bienvenido al Sistema</h1>
            <p class="lead">Hotel GrandPalace - Gestión Integral</p>
            <ul class="feature-list">
                <li><i class="bi bi-check-circle"></i> Gestión de Reservas</li>
                <li><i class="bi bi-check-circle"></i> Control de Habitaciones</li>
                <li><i class="bi bi-check-circle"></i> Facturación Automática</li>
                <li><i class="bi bi-check-circle"></i> Reportes en Tiempo Real</li>
                <li><i class="bi bi-check-circle"></i> Gestión de Inventario</li>
            </ul>
            <div class="mt-4">
                <small>Sistema desarrollado para optimizar la gestión hotelera</small>
            </div>
        </div>

        <!-- Right Side - Login Form -->
        <div class="login-right">
            <div class="login-header">
                <h2>Iniciar Sesión</h2>
                <p class="text-muted">Ingresa tus credenciales para acceder al sistema</p>
            </div>

            <?php
            if(isset($_SESSION['login_error'])){
                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        '.$_SESSION['login_error'].'
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                unset($_SESSION['login_error']);
            }
            ?>

            <form method="POST" action="login_action.php">
                <div class="mb-3">
                    <label for="usuario" class="form-label">
                        <i class="bi bi-person"></i> Usuario
                    </label>
                    <input type="text" 
                           name="usuario" 
                           class="form-control" 
                           placeholder="Ingresa tu usuario" 
                           required
                           autocomplete="username">
                </div>

                <div class="mb-3">
                    <label for="contrasena" class="form-label">
                        <i class="bi bi-lock"></i> Contraseña
                    </label>
                    <div class="password-container">
                        <input type="password" 
                               name="contrasena" 
                               class="form-control" 
                               placeholder="Ingresa tu contraseña" 
                               required
                               autocomplete="current-password"
                               id="passwordInput">
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="rememberMe">
                    <label class="form-check-label" for="rememberMe">Recordar sesión</label>
                </div>

                <button type="submit" class="btn btn-login text-white w-100 mb-3">
                    <i class="bi bi-box-arrow-in-right"></i> Ingresar al Sistema
                </button>

                <div class="text-center">
                    <small class="text-muted">
                        <i class="bi bi-shield-check"></i> Sistema seguro
                    </small>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar/ocultar contraseña
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('passwordInput');
            const togglePassword = document.getElementById('togglePassword');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
            });
        });
    </script>
</body>
</html>