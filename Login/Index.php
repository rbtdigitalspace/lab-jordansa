<?php
declare(strict_types=1);

// Marca que permite cargar config.php (si alguien abre config.php directo, no hace nada)
define('APP_BOOT', true);

/* ---------- Ubicación del config.php privado ----------
 * Está fuera de public_html, en private_html/jordansa/config.php.
 * Subimos carpeta por carpeta desde aquí hasta encontrarlo, así funciona
 * sin importar cuántos niveles haya entre este archivo y private_html.
 */
const CONFIG_REL = 'private_html/jordansa/Login/config.php';

function config_path(): string {
    $dir = __DIR__;
    for ($i = 0; $i < 6; $i++) {
        $file = $dir . '/' . CONFIG_REL;
        if (is_file($file)) return $file;
        $parent = dirname($dir);
        if ($parent === $dir) break;   // llegamos a la raíz del disco
        $dir = $parent;
    }
    error_log('No se encontró ' . CONFIG_REL);
    http_response_code(500);
    exit('Error de configuración.');
}

// Cookie de sesión más segura: no accesible desde JavaScript, solo por https y sin envío entre sitios
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
require_once config_path();

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function go(string $url): never { header('Location: ' . $url); exit; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) exit('Solicitud no válida.'); }
function user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $q = db()->prepare('SELECT id,name,email FROM users WHERE id=?');
    $q->execute([(int)$_SESSION['user_id']]);
    return $q->fetch() ?: null;
}
function start_page(string $title): void {
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).'</title><style>body{font-family:Arial;background:#f3f5f7;margin:0;padding:40px;color:#17202a}.box{max-width:430px;margin:auto;background:#fff;padding:28px;border-radius:12px;box-shadow:0 8px 25px #0002}h1{margin-top:0}label{display:block;margin-top:14px;font-weight:bold}input{width:100%;box-sizing:border-box;padding:11px;margin-top:6px;border:1px solid #ccd3da;border-radius:7px}button{width:100%;padding:12px;margin-top:20px;background:#673de6;border:0;border-radius:7px;color:#fff;font-weight:bold}.links{text-align:center;margin-top:18px}.links a{color:#673de6}.error{background:#ffe5e5;color:#a00;padding:10px;border-radius:7px;margin:10px 0}.ok{background:#e3f7e9;color:#176b35;padding:10px;border-radius:7px;margin:10px 0}</style></head><body><main class="box">';
}
function end_page(): void { echo '</main></body></html>'; }

$action = $_GET['action'] ?? 'login';
$errors = [];
$notice = '';

if ($action === 'logout') { $_SESSION=[]; session_destroy(); go('?action=login'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $form = $_POST['form'] ?? '';

    if ($form === 'register') {
        $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $pass=(string)($_POST['password']??''); $confirm=(string)($_POST['password_confirmation']??'');
        if ($name==='' || strlen($name)>120) $errors[]='Escribe un nombre válido.';
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Escribe un correo válido.';
        if (strlen($pass)<8) $errors[]='La contraseña debe tener al menos 8 caracteres.';
        if ($pass!==$confirm) $errors[]='Las contraseñas no coinciden.';
        if (!$errors) {
            $q=db()->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]);
            if ($q->fetch()) $errors[]='Ese correo ya está registrado.';
            else { $q=db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)'); $q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]); $notice='Cuenta creada. Ya puedes iniciar sesión.'; $action='login'; }
        }
    }

    if ($form === 'login') {
        $email=strtolower(trim((string)($_POST['email']??''))); $pass=(string)($_POST['password']??'');
        $q=db()->prepare('SELECT id,name,email,password_hash FROM users WHERE email=?'); $q->execute([$email]); $u=$q->fetch();
        if (!$u || !password_verify($pass,$u['password_hash'])) $errors[]='El correo o la contraseña no son correctos.';
        else { session_regenerate_id(true); $_SESSION['user_id']=(int)$u['id']; go('?action=dashboard'); }
    }

    if ($form === 'forgot') {
        $email=strtolower(trim((string)($_POST['email']??''))); $q=db()->prepare('SELECT id,name FROM users WHERE email=?'); $q->execute([$email]); $u=$q->fetch();
        $notice='Si el correo está registrado, recibirás instrucciones para recuperar la contraseña.';
        if ($u) {
            $raw=bin2hex(random_bytes(32)); $hash=hash('sha256',$raw); db()->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([(int)$u['id']]);
            $q=db()->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))'); $q->execute([(int)$u['id'],$hash]);
            $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http'; $link=$scheme.'://'.($_SERVER['HTTP_HOST']??'jordansa.rbtdigitalspace.com').rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/').'/index.php?action=reset&token='.urlencode($raw);
            @mail($email,APP_NAME.': restablecer contraseña',"Hola {$u['name']},\n\nAbre este enlace:\n$link\n\nCaduca en 1 hora.",'From: '.MAIL_FROM."\r\nReply-To: ".MAIL_FROM);
        }
    }

    if ($form === 'reset') {
        $token=(string)($_POST['token']??''); $pass=(string)($_POST['password']??''); $confirm=(string)($_POST['password_confirmation']??'');
        if (strlen($pass)<8) $errors[]='La contraseña debe tener al menos 8 caracteres.';
        if ($pass!==$confirm) $errors[]='Las contraseñas no coinciden.';
        $q=db()->prepare('SELECT id,user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW()'); $q->execute([hash('sha256',$token)]); $r=$q->fetch();
        if (!$r) $errors[]='El enlace no es válido o ya caducó.';
        if (!$errors) { db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),(int)$r['user_id']]); db()->prepare('UPDATE password_resets SET used_at=NOW() WHERE id=?')->execute([(int)$r['id']]); $notice='Contraseña actualizada. Ya puedes iniciar sesión.'; $action='login'; }
    }
}

$u=user();
if ($action==='dashboard' && !$u) go('?action=login');
start_page(ucfirst($action));
foreach($errors as $x) echo '<div class="error">'.e($x).'</div>';
if($notice) echo '<div class="ok">'.e($notice).'</div>';

if($action==='dashboard') echo '<h1>Bienvenido, '.e($u['name']).'</h1><p>'.e($u['email']).'</p><p class="links"><a href="?action=logout">Cerrar sesión</a></p>';
elseif($action==='register') echo '<h1>Crear cuenta</h1><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="form" value="register"><label>Nombre</label><input name="name" required><label>Correo</label><input type="email" name="email" required><label>Contraseña</label><input type="password" name="password" minlength="8" required><label>Repetir contraseña</label><input type="password" name="password_confirmation" minlength="8" required><button>Crear cuenta</button></form><p class="links"><a href="?action=login">Volver al login</a></p>';
elseif($action==='forgot') echo '<h1>Recuperar contraseña</h1><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="form" value="forgot"><label>Correo</label><input type="email" name="email" required><button>Enviar instrucciones</button></form><p class="links"><a href="?action=login">Volver al login</a></p>';
elseif($action==='reset') { $token=(string)($_GET['token']??$_POST['token']??''); echo '<h1>Nueva contraseña</h1><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="form" value="reset"><input type="hidden" name="token" value="'.e($token).'"><label>Nueva contraseña</label><input type="password" name="password" minlength="8" required><label>Repetir contraseña</label><input type="password" name="password_confirmation" minlength="8" required><button>Guardar</button></form>'; }
else echo '<h1>Iniciar sesión</h1><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="form" value="login"><label>Correo</label><input type="email" name="email" required><label>Contraseña</label><input type="password" name="password" required><button>Entrar</button></form><p class="links"><a href="?action=register">Crear cuenta</a> · <a href="?action=forgot">¿Olvidaste tu contraseña?</a></p>';
end_page();
