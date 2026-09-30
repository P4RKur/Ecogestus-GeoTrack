<?php
/**
 * EcoGestus GeoTrack — teste do alojamento (cPanel).
 *
 * Verifica se o alojamento consegue correr o GeoTrack e se a ligação a um PostgreSQL externo (Neon)
 * é viável: porta desbloqueada e tempo de resposta.
 *
 * COMO USAR
 *   1. Preencha NEON_URL abaixo com o endereço de ligação do Neon (Dashboard → Connect).
 *      Opcional: preencha MYSQL_* com uma base de dados MySQL de teste criada no cPanel.
 *   2. Envie este ficheiro para public_html pelo File Manager do cPanel.
 *   3. Abra no browser:  https://ecogestus.com/teste-alojamento.php?t=<ACCESS_TOKEN>
 *   4. APAGUE o ficheiro do alojamento logo a seguir (contém a palavra-passe da base de dados).
 *
 * Não altera nada: só lê informação e faz consultas "SELECT". Nunca mostra palavras-passe.
 *
 * Compatível com PHP 7.0+ de propósito: serve também para descobrir que versão uma pasta está a usar.
 */

const ACCESS_TOKEN = 'b365bf2c7f60d10d8e234573';

// Ex.: postgresql://utilizador:palavra-passe@ep-xxxx-123456.eu-central-1.aws.neon.tech/neondb?sslmode=require
const NEON_URL = '';

// Opcional (plano B): base de dados MySQL do cPanel.
const MYSQL_HOST = 'localhost';
const MYSQL_DATABASE = '';
const MYSQL_USERNAME = '';
const MYSQL_PASSWORD = '';

// ---------------------------------------------------------------------------------------------------

if (! hash_equals(ACCESS_TOKEN, (string) ($_GET['t'] ?? ''))) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
@set_time_limit(60);

$rows = [];
function row(string $section, string $label, ?bool $ok, string $value, string $note = ''): void
{
    global $rows;
    $rows[] = compact('section', 'label', 'ok', 'value', 'note');
}

function ms(float $seconds): string
{
    return number_format($seconds * 1000, 1, ',', '.').' ms';
}

function bytes(string $ini): int
{
    $v = trim($ini);
    $n = (int) $v;

    switch (strtolower(substr($v, -1))) {
        case 'g': return $n * 1024 ** 3;
        case 'm': return $n * 1024 ** 2;
        case 'k': return $n * 1024;
        default: return $n;
    }
}

/** Remove palavras-passe de mensagens de erro. */
function clean(string $message, array $secrets): string
{
    foreach (array_filter($secrets) as $s) {
        $message = str_replace($s, '***', $message);
    }

    return $message;
}

// ------------------------------------------------------------------ 1. PHP

row('PHP', 'Versão do PHP', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION,
    'o GeoTrack precisa de 8.2+ (na pasta dele; o resto do site pode continuar noutra versão)');

foreach (['pdo_pgsql', 'pdo_mysql', 'intl', 'gd', 'zip', 'fileinfo', 'mbstring', 'bcmath', 'xmlwriter', 'curl', 'openssl'] as $ext) {
    $needed = ! in_array($ext, ['pdo_pgsql', 'pdo_mysql'], true);
    row('PHP', "Extensão {$ext}", extension_loaded($ext) ? true : ($needed ? false : null),
        extension_loaded($ext) ? 'ativa' : 'em falta',
        $ext === 'pdo_pgsql' ? 'para PostgreSQL (Neon)' : ($ext === 'pdo_mysql' ? 'para MySQL (plano B)' : ''));
}

$mem = ini_get('memory_limit');
row('PHP', 'memory_limit', $mem === '-1' || bytes($mem) >= 256 * 1024 ** 2, $mem, 'recomendado 256M ou mais');
$met = (int) ini_get('max_execution_time');
row('PHP', 'max_execution_time', $met === 0 || $met >= 120, $met.' s', 'recomendado 120 s ou mais');
foreach (['upload_max_filesize', 'post_max_size'] as $k) {
    row('PHP', $k, bytes(ini_get($k)) >= 20 * 1024 ** 2, ini_get($k), 'recomendado 20M ou mais');
}
$disabled = array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions'))));
$needFns = array_intersect(['proc_open', 'symlink', 'putenv'], $disabled);
row('PHP', 'Funções desativadas relevantes', $needFns ? null : true, $needFns ? implode(', ', $needFns) : 'nenhuma',
    'proc_open/symlink ajudam na instalação, mas há alternativas');

// ------------------------------------------------------------------ 2. Alojamento

$free = @disk_free_space(__DIR__);
row('Alojamento', 'Espaço livre no disco do servidor', null, $free ? number_format($free / 1024 ** 3, 1, ',', '.').' GB' : 'desconhecido',
    'é o disco do servidor, não a quota do plano (ver "Disk Usage" no cPanel)');

$trace = null;
if (function_exists('curl_init')) {
    $ch = curl_init('https://www.cloudflare.com/cdn-cgi/trace');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
    $t0 = microtime(true);
    $trace = curl_exec($ch);
    $httpsTime = microtime(true) - $t0;
    curl_close($ch);
}
if ($trace) {
    parse_str(str_replace("\n", '&', trim($trace)), $info);
    row('Alojamento', 'Ligações HTTPS de saída', true, 'funcionam ('.ms($httpsTime).')', 'necessárias para fotografias (S3/R2) e mapas');
    row('Alojamento', 'Localização aproximada do servidor', null,
        ($info['loc'] ?? '?').' · centro Cloudflare mais próximo: '.($info['colo'] ?? '?'),
        'o Neon deve ficar na região mais próxima');
} else {
    row('Alojamento', 'Ligações HTTPS de saída', false, 'falharam', 'sem isto não há fotografias em S3/R2');
}

// ------------------------------------------------------------------ 3. PostgreSQL externo (Neon)

if (NEON_URL === '') {
    row('Neon', 'Endereço de ligação', null, 'por preencher', 'preencha NEON_URL no topo do ficheiro');
} else {
    $u = parse_url(NEON_URL);
    $host = $u['host'] ?? '';
    $port = (int) ($u['port'] ?? 5432);
    $db = ltrim($u['path'] ?? '', '/') ?: 'neondb';
    $user = urldecode($u['user'] ?? '');
    $pass = urldecode($u['pass'] ?? '');
    $secrets = [$pass, $u['pass'] ?? ''];

    row('Neon', 'Servidor', null, "{$host}:{$port} · base de dados {$db}");

    $t0 = microtime(true);
    $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
    $resolved = $ip !== $host || filter_var($host, FILTER_VALIDATE_IP);
    row('Neon', 'DNS', (bool) $resolved, $resolved ? "{$ip} (".ms(microtime(true) - $t0).')' : 'não resolve');

    $t0 = microtime(true);
    $sock = @fsockopen($host, $port, $errno, $errstr, 8);
    if ($sock) {
        fclose($sock);
        row('Neon', "Porta {$port} de saída", true, 'aberta ('.ms(microtime(true) - $t0).')', 'tempo de ida e volta até ao Neon');
    } else {
        row('Neon', "Porta {$port} de saída", false, "bloqueada ou inacessível ({$errno} {$errstr})",
            'o alojamento não deixa sair para o PostgreSQL: opção Neon inviável (ou pedir ao suporte)');
    }

    // "Network is unreachable" pode ser só IPv6 sem rede: tentar também diretamente pelo IPv4.
    if (! $sock && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $t0 = microtime(true);
        $sock4 = @fsockopen($ip, $port, $errno4, $errstr4, 8);
        if ($sock4) {
            fclose($sock4);
            $sock = true;
            row('Neon', "Porta {$port} por IPv4 ({$ip})", true, 'aberta ('.ms(microtime(true) - $t0).')',
                'o bloqueio era só no IPv6: a ligação faz-se por IPv4');
        } else {
            row('Neon', "Porta {$port} por IPv4 ({$ip})", false, "bloqueada ({$errno4} {$errstr4})",
                'bloqueio da firewall do alojamento: pedir ao suporte para abrir a saída TCP 5432');
        }
    }

    if ($sock !== false && extension_loaded('pdo_pgsql')) {
        // Clientes PostgreSQL antigos não enviam o nome do servidor (SNI): o Neon precisa então do "endpoint".
        $endpoint = explode('.', $host)[0];
        $endpoint = preg_replace('/-pooler$/', '', $endpoint);
        $attempts = [
            "pgsql:host={$host};port={$port};dbname={$db};sslmode=require",
            "pgsql:host={$host};port={$port};dbname={$db};sslmode=require;options='endpoint={$endpoint}'",
        ];
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // hostaddr força o IPv4; host continua a ser usado para o certificado SSL
            $attempts[] = "pgsql:host={$host};hostaddr={$ip};port={$port};dbname={$db};sslmode=require;options='endpoint={$endpoint}'";
        }
        $pdo = null;
        $lastError = '';
        foreach ($attempts as $i => $dsn) {
            try {
                $t0 = microtime(true);
                $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 15]);
                row('Neon', 'Ligação à base de dados', true, 'ok em '.ms(microtime(true) - $t0),
                    ($i ? 'com o parâmetro "endpoint" (cliente antigo) · ' : '').'a 1.ª ligação pode demorar mais se a base de dados estava a dormir');
                break;
            } catch (Throwable $e) {
                $lastError = clean($e->getMessage(), $secrets);
            }
        }

        if (! $pdo) {
            row('Neon', 'Ligação à base de dados', false, $lastError);
        } else {
            $version = $pdo->query('show server_version')->fetchColumn();
            row('Neon', 'Versão do PostgreSQL', version_compare($version, '14', '>='), $version);

            $postgis = $pdo->query("select default_version from pg_available_extensions where name = 'postgis'")->fetchColumn();
            row('Neon', 'PostGIS disponível', (bool) $postgis, $postgis ?: 'não');

            // Aquecer e medir 30 consultas simples (cada uma é uma ida e volta ao Neon).
            $pdo->query('select 1');
            $times = [];
            for ($i = 0; $i < 30; $i++) {
                $t0 = microtime(true);
                $pdo->query('select 1')->fetchColumn();
                $times[] = microtime(true) - $t0;
            }
            sort($times);
            $median = $times[intdiv(count($times), 2)];
            $p90 = $times[(int) floor(count($times) * 0.9)];
            row('Neon', 'Tempo por consulta (mediana)', $median < 0.020 ? true : ($median < 0.050 ? null : false), ms($median),
                'bom < 20 ms · aceitável 20–50 ms · lento > 50 ms');
            row('Neon', 'Tempo por consulta (90% abaixo de)', null, ms($p90));

            // Uma página típica do painel faz ~40 consultas; uma sincronização de 10 registos, ~60.
            row('Neon', 'Estimativa: página do painel', null, '≈ '.ms($median * 40).' só em espera pela base de dados');
        }
    } elseif (! extension_loaded('pdo_pgsql')) {
        row('Neon', 'Ligação à base de dados', false, 'extensão pdo_pgsql em falta');
    }
}

// ------------------------------------------------------------------ 4. MySQL do cPanel (opcional)

if (MYSQL_DATABASE !== '') {
    if (! extension_loaded('pdo_mysql')) {
        row('MySQL', 'Ligação', false, 'extensão pdo_mysql em falta');
    } else {
        try {
            $t0 = microtime(true);
            $my = new PDO('mysql:host='.MYSQL_HOST.';dbname='.MYSQL_DATABASE.';charset=utf8mb4', MYSQL_USERNAME, MYSQL_PASSWORD,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
            row('MySQL', 'Ligação', true, 'ok em '.ms(microtime(true) - $t0));
            $v = $my->query('select version()')->fetchColumn();
            $maria = stripos($v, 'mariadb') !== false;
            $num = preg_replace('/[^0-9.].*$/', '', $v);
            row('MySQL', 'Versão', $maria ? version_compare($num, '10.5', '>=') : version_compare($num, '8.0', '>='), $v,
                'precisa de MySQL 8.0+ ou MariaDB 10.5+');
            $my->query('select 1');
            $times = [];
            for ($i = 0; $i < 30; $i++) {
                $t0 = microtime(true);
                $my->query('select 1')->fetchColumn();
                $times[] = microtime(true) - $t0;
            }
            sort($times);
            row('MySQL', 'Tempo por consulta (mediana)', null, ms($times[15]), 'para comparar com o Neon');
        } catch (Throwable $e) {
            row('MySQL', 'Ligação', false, clean($e->getMessage(), [MYSQL_PASSWORD]));
        }
    }
}

// ------------------------------------------------------------------ resultado

$fails = array_filter($rows, function ($r) { return $r['ok'] === false; });
?>
<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Teste do alojamento · GeoTrack</title>
    <style>
        body { font: 15px/1.45 system-ui, sans-serif; margin: 0; padding: 24px 16px; background: #f5f7f6; color: #14231c; }
        main { max-width: 900px; margin: 0 auto; }
        h1 { font-size: 1.4rem; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; margin-top: 16px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e3e8e5; vertical-align: top; }
        th { background: #1b6b4a; color: #fff; font-size: .8rem; text-transform: uppercase; letter-spacing: .05em; }
        td.s { font-weight: 600; white-space: nowrap; }
        td.n { color: #5b6b63; font-size: .85rem; }
        .ok { color: #1e8e3e; } .ko { color: #c62828; font-weight: 700; } .info { color: #8a6d1e; }
        .box { background: #fff; border-left: 4px solid #1b6b4a; padding: 10px 14px; margin-top: 16px; border-radius: 4px; }
        .warn { border-color: #c62828; }
        .wrap { overflow-x: auto; }
    </style>
</head>
<body>
<main>
    <h1>Teste do alojamento — EcoGestus GeoTrack</h1>
    <div>PHP <?= htmlspecialchars(PHP_VERSION) ?> · <?= htmlspecialchars(date('d/m/Y H:i')) ?></div>

    <div class="box <?= $fails ? 'warn' : '' ?>">
        <?= $fails
            ? '<b>'.count($fails).' problema(s)</b> assinalado(s) a vermelho.'
            : '<b>Sem problemas bloqueantes.</b> Os pontos a amarelo são informativos.' ?>
        Copie esta página (ou tire uma captura de ecrã) e envie-a. <b>Depois apague o ficheiro do alojamento.</b>
    </div>

    <div class="wrap">
    <table>
        <tr><th>Área</th><th>Verificação</th><th>Resultado</th><th>Nota</th></tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td class="s"><?= htmlspecialchars($r['section']) ?></td>
                <td><?= htmlspecialchars($r['label']) ?></td>
                <td class="<?= $r['ok'] === true ? 'ok' : ($r['ok'] === false ? 'ko' : 'info') ?>">
                    <?= $r['ok'] === true ? '✔' : ($r['ok'] === false ? '✘' : '•') ?>
                    <?= htmlspecialchars($r['value']) ?>
                </td>
                <td class="n"><?= htmlspecialchars($r['note']) ?></td>
            </tr>
        <?php endforeach ?>
    </table>
    </div>
</main>
</body>
</html>
