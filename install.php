<?php
declare(strict_types=1);

$root = __DIR__;
$lock = $root.'/storage/installed.lock';
$errors = [];
$success = false;
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function envValue(string $v): string { return '"'.str_replace(["\\", '"', "\r", "\n"], ["\\\\", '\\"', '', ''], $v).'"'; }

if (is_file($lock)) {
    http_response_code(403);
    exit('Installer is locked. Remove storage/installed.lock only if you intentionally need to reinstall.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dbHost = trim((string)($_POST['db_host'] ?? ''));
    $dbPort = trim((string)($_POST['db_port'] ?? '3306'));
    $dbName = trim((string)($_POST['db_name'] ?? ''));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $appUrl = rtrim(trim((string)($_POST['app_url'] ?? '')), '/');
    $storeName = trim((string)($_POST['store_name'] ?? 'My Store'));
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPassword = (string)($_POST['admin_password'] ?? '');
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid admin email is required.';
    if (strlen($adminPassword) < 12) $errors[] = 'Admin password must be at least 12 characters.';
    if ($dbHost === '' || $dbName === '' || $dbUser === '' || $appUrl === '' || $storeName === '') $errors[] = 'Please complete all required fields.';
    foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'curl', 'gd', 'bcmath', 'zip', 'intl'] as $ext) {
        if (!extension_loaded($ext)) $errors[] = 'Required PHP extension is missing: '.$ext;
    }
    if (!is_file($root.'/vendor/autoload.php')) $errors[] = 'Composer dependencies are missing: vendor/autoload.php was not found. This source package cannot run until vendor dependencies are installed.';
    foreach ([$root, $root.'/storage', $root.'/bootstrap/cache', $root.'/storage/framework', $root.'/storage/logs'] as $dir) {
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) $errors[] = 'Could not create required directory: '.basename($dir);
        elseif (!is_writable($dir)) $errors[] = 'Directory is not writable: '.basename($dir);
    }
    if (!filter_var($appUrl, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $appUrl)) $errors[] = 'Website URL must be a valid http:// or https:// URL.';
    if (!$errors) {
        try {
            new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $key = 'base64:'.base64_encode(random_bytes(32));
            $env = "APP_NAME=".envValue($storeName)."\nAPP_ENV=production\nAPP_KEY={$key}\nAPP_DEBUG=false\nAPP_URL=".envValue($appUrl)."\nAPP_LOCALE=en\nAPP_FALLBACK_LOCALE=en\nAPP_TIMEZONE=Asia/Dhaka\nAPP_MAINTENANCE_DRIVER=file\nBROADCAST_CONNECTION=log\n\nLOG_CHANNEL=stack\nLOG_LEVEL=error\nDB_CONNECTION=mysql\nDB_HOST=".envValue($dbHost)."\nDB_PORT=".envValue($dbPort)."\nDB_DATABASE=".envValue($dbName)."\nDB_USERNAME=".envValue($dbUser)."\nDB_PASSWORD=".envValue($dbPass)."\nSESSION_DRIVER=file\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\nFILESYSTEM_DISK=public\nMAIL_MAILER=log\nSHOPPER_ADMIN_EMAIL=".envValue($adminEmail)."\nSHOPPER_ADMIN_PASSWORD=".envValue($adminPassword)."\nSHOPPER_STORE_NAME=".envValue($storeName)."\nSHOPPER_STORE_EMAIL=".envValue($adminEmail)."\n";
            if (file_put_contents($root.'/.env', $env, LOCK_EX) === false) throw new RuntimeException('Could not write .env. Check file permissions.');
            require $root.'/vendor/autoload.php';
            $app = require $root.'/bootstrap/app.php';
            $run = static function(array $args) use ($app): void {
                $input = new Symfony\Component\Console\Input\ArrayInput($args);
                $input->setInteractive(false);
                $code = $app->handleCommand($input);
                if ($code !== 0) throw new RuntimeException('Laravel command failed: '.($args['command'] ?? 'unknown'));
            };
            $run(['command'=>'migrate', '--force'=>true]);
            $run(['command'=>'db:seed', '--force'=>true]);
            $run(['command'=>'storage:link']);
            $run(['command'=>'optimize:clear']);
            if (!is_dir($root.'/storage')) mkdir($root.'/storage', 0755, true);
            file_put_contents($lock, 'Installed at '.date(DATE_ATOM));
            $success = true;
        } catch (Throwable $e) {
            $errors[] = 'Installation failed: '.$e->getMessage();
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Shop Setup</title><style>
*{box-sizing:border-box}body{margin:0;background:#f6f3f2;color:#292524;font:15px/1.5 Arial,sans-serif}.wrap{max-width:680px;margin:40px auto;padding:0 16px}.panel{background:#fff;border:1px solid #e7e5e4;border-radius:16px;padding:28px;box-shadow:0 12px 40px #0000000a}h1{margin:0 0 6px;font-size:26px}p{color:#78716c;margin:0 0 20px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}label{display:block;font-weight:600;margin:0 0 5px}input{width:100%;padding:11px;border:1px solid #d6d3d1;border-radius:8px;font:inherit}.field{margin-bottom:14px}.wide{grid-column:1/-1}button{background:#292524;color:#fff;border:0;border-radius:9px;padding:13px 18px;font-weight:700;width:100%;cursor:pointer}.error{background:#fff1f2;color:#9f1239;padding:12px;border-radius:9px;margin:12px 0}.ok{background:#ecfdf5;color:#065f46;padding:16px;border-radius:9px}.note{font-size:13px;color:#78716c;margin-top:16px}@media(max-width:560px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}}
</style></head><body><main class="wrap"><section class="panel"><h1>Modern Store Setup</h1><p>Configure your store and database. Admin panel: /cpanel</p>
<?php if ($success): ?><div class="ok"><strong>Installation completed.</strong><br>Storefront: <a href="<?=h($appUrl)?>"><?=h($appUrl)?></a><br>Admin: <a href="<?=h($appUrl)?>/cpanel"><?=h($appUrl)?>/cpanel</a><br>Admin email: <?=h($adminEmail)?><br><strong>Delete install.php now.</strong></div>
<?php else: ?><?php foreach($errors as $e): ?><div class="error"><?=h($e)?></div><?php endforeach; ?>
<form method="post"><div class="grid">
<div class="field wide"><label>Website URL</label><input name="app_url" type="url" placeholder="https://yourdomain.com" required value="<?=h((string)($_POST['app_url']??''))?>"></div>
<div class="field wide"><label>Store name</label><input name="store_name" required value="<?=h((string)($_POST['store_name']??'My Store'))?>"></div>
<div class="field"><label>Database host</label><input name="db_host" required value="<?=h((string)($_POST['db_host']??'localhost'))?>"></div><div class="field"><label>Database port</label><input name="db_port" value="<?=h((string)($_POST['db_port']??'3306'))?>"></div>
<div class="field"><label>Database name</label><input name="db_name" required value="<?=h((string)($_POST['db_name']??''))?>"></div><div class="field"><label>Database username</label><input name="db_user" required value="<?=h((string)($_POST['db_user']??''))?>"></div>
<div class="field wide"><label>Database password</label><input name="db_pass" type="password" value=""></div>
<div class="field"><label>Admin email</label><input name="admin_email" type="email" required value="<?=h((string)($_POST['admin_email']??''))?>"></div><div class="field"><label>Admin password (12+ chars)</label><input name="admin_password" type="password" minlength="12" required></div>
<div class="wide"><button type="submit">Install Store</button></div></div></form><div class="note">PHP 8.4+ and MySQL required. Composer dependencies (vendor/) and compiled frontend assets (public/build/) must already be included. The installer does not download them.</div><?php endif; ?></section></main></body></html>
