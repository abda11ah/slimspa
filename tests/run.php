<?php

declare(strict_types=1);

error_reporting(E_ALL);

$root = dirname(__DIR__);
putenv('APP_ENV=test');
require $root . '/vendor/autoload.php';

use BlogCms\ApcuTranslationCache;
use BlogCms\ArrayTranslationCache;
use BlogCms\ArticleRepository;
use BlogCms\CategoryRepository;
use BlogCms\CommentRepository;
use BlogCms\Config;
use BlogCms\Database;
use BlogCms\DatabaseConfigWriter;
use BlogCms\DatabaseException;
use BlogCms\HcaptchaVerifier;
use BlogCms\RichText;
use BlogCms\DataFile;
use BlogCms\Slug;
use BlogCms\Translations;
use BlogCms\ValidationException;

$GLOBALS['pass'] = 0;
$GLOBALS['fail'] = 0;
$GLOBALS['failures'] = [];

function ok(bool $cond, string $msg): void
{
    if ($cond) {
        $GLOBALS['pass']++;
        return;
    }
    $GLOBALS['fail']++;
    $GLOBALS['failures'][] = $msg;
    echo "FAIL: $msg\n";
}

function eq(mixed $actual, mixed $expected, string $msg): void
{
    ok($actual === $expected, $msg . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')');
}

function contains(string $hay, string $needle, string $msg): void
{
    ok(str_contains($hay, $needle), $msg . " (missing '$needle')");
}

function notContains(string $hay, string $needle, string $msg): void
{
    ok(!str_contains($hay, $needle), $msg . " (unexpected '$needle')");
}

function test(string $name, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        $GLOBALS['fail']++;
        $GLOBALS['failures'][] = "$name threw: " . $e->getMessage();
        echo "FAIL: $name threw " . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() . "\n";
    }
}

function freePort(): int
{
    $s = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if ($s === false) {
        throw new RuntimeException("Cannot allocate port: $errstr");
    }
    $name = stream_socket_get_name($s, false);
    fclose($s);
    return (int) substr((string) $name, strrpos((string) $name, ':') + 1);
}

/** @return array{tmp: string, dbPath: string} */
function makeState(string $root): array
{
    $tmp = sys_get_temp_dir() . '/blogcms-test-' . getmypid() . '-' . bin2hex(random_bytes(4));
    mkdir($tmp, 0700, true);
    mkdir($tmp . '/storage', 0700, true);
    mkdir($tmp . '/lang', 0755, true);
    foreach (glob($root . '/lang/*.php') ?: [] as $file) {
        copy($file, $tmp . '/lang/' . basename($file));
    }
    $dbPath = $tmp . '/storage/database.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo->exec((string) file_get_contents($root . '/config/init.sql'));
    chmod($dbPath, 0600);
    (new DataFile($tmp . '/storage/database.php', 0600, 0700))->write([
        'driver' => 'sqlite',
        'sqlite_path' => $dbPath,
    ]);
    return ['tmp' => $tmp, 'dbPath' => $dbPath];
}

function rmTree(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($dir);
}

$servers = [];

function startServer(string $root, string $tmp, array $envOverrides = [], string $name = 'primary'): array
{
    global $servers;
    $port = freePort();
    $env = array_merge(getenv(), [
        'APP_ENV' => 'test',
        'CWF_DB_CONFIG' => $tmp . '/storage/database.php',
        'CWF_SECRETS_FILE' => $tmp . '/storage/secrets.php',
        'CWF_STORAGE_DIR' => $tmp . '/storage',
        'CWF_LANG_DIR' => $tmp . '/lang',
        'CWF_HCAPTCHA_VERIFY_URL' => 'http://127.0.0.1:9',
        'CWF_HCAPTCHA_TIMEOUT' => '1',
    ], $envOverrides);
    $log = $tmp . '/server-' . $name . '.log';
    $proc = proc_open(
        [PHP_BINARY, '-d', 'apc.enable_cli=1', '-S', "127.0.0.1:$port", '-t', $root . '/public', $root . '/index.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
        $pipes,
        $root,
        $env
    );
    if (!is_resource($proc)) {
        throw new RuntimeException("Could not start server $name");
    }
    $deadline = microtime(true) + 8;
    $ready = false;
    while (microtime(true) < $deadline) {
        $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if ($fp) {
            fclose($fp);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    if (!$ready) {
        proc_terminate($proc);
        throw new RuntimeException("Server $name did not start: " . @file_get_contents($log));
    }
    $entry = ['base' => "http://127.0.0.1:$port", 'proc' => $proc, 'log' => $log, 'tmp' => $tmp];
    $servers[] = $entry;
    return $entry;
}

register_shutdown_function(static function () use (&$servers): void {
    foreach ($servers as $srv) {
        if (isset($srv['proc']) && is_resource($srv['proc'])) {
            proc_terminate($srv['proc']);
            proc_close($srv['proc']);
        }
        if (!empty($srv['tmp']) && str_starts_with($srv['tmp'], sys_get_temp_dir() . '/blogcms-test-')) {
            rmTree($srv['tmp']);
        }
    }
});

class Client
{
    public string $lastHead = '';
    private string $cookieFile;

    public function __construct(public string $base, string $tmp, string $name = 'client')
    {
        $this->cookieFile = $tmp . '/cookies-' . $name . '-' . bin2hex(random_bytes(3));
    }

    /** @return array{0:int,1:string,2:string} */
    public function req(string $method, string $path, array|string|null $data = null, array $headers = []): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : $data);
        }
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
                throw new RuntimeException("curl $method $path failed: $err");
        }
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $head = substr((string) $raw, 0, $hsize);
        $body = substr((string) $raw, $hsize);
        $this->lastHead = $head;
        return [$status, $head, $body];
    }

    public function get(string $path, array $headers = []): array
    {
        return $this->req('GET', $path, null, $headers);
    }

    public function post(string $path, array|string $data, array $headers = []): array
    {
        return $this->req('POST', $path, $data, $headers);
    }

    /** @param array<string, mixed> $fields @param array<string, string> $files */
    public function postMultipart(string $path, array $fields, array $files): array
    {
        $ch = curl_init($this->base . $path);
        $post = $fields;
        foreach ($files as $name => $filePath) {
            $post[$name] = new CURLFile($filePath);
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_POSTFIELDS => $post,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new RuntimeException('curl multipart POST ' . $path . ' failed: ' . curl_error($ch));
        }
        $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $head = substr((string) $raw, 0, $hsize);
        $body = substr((string) $raw, $hsize);
        $this->lastHead = $head;
        return [$status, $head, $body];
    }
}

function csrfFrom(string $html): string
{
    if (!preg_match('/name="_csrf" value="([^"]+)"/', $html, $m)) {
        throw new RuntimeException('CSRF token not found in HTML');
    }
    return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function dbPdo(string $dbPath): PDO
{
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function loginClient(Client $client, string $user = 'admin', string $pass = 'admin123'): array
{
    [$s, $h, $b] = $client->get('/admin/login');
    $csrf = csrfFrom($b);
    [$s, $h, $b] = $client->post('/admin/login?lang=fr', ['_csrf' => $csrf, 'username' => $user, 'password' => $pass]);
    return [$s, $h, $b];
}

function withCsrf(Client $client, string $page, array $data): array
{
    [$s, $h, $b] = $client->get($page);
    $csrf = csrfFrom($b);
    return $data + ['_csrf' => $csrf];
}

// ---------------------------------------------------------------------------
// Unit tests
// ---------------------------------------------------------------------------

test('slug rules', static function (): void {
    eq(Slug::normalize('Été à Paris'), 'ete-a-paris', 'accented slug normalisation');
    eq(Slug::normalize('  !!!  '), '', 'unnormalisable slug empty');
    $existing = ['hello' => true];
    eq(Slug::resolve('', 'Hello', static fn (string $s): bool => isset($existing[$s])), 'hello-2', 'derived collision suffix');
    eq(Slug::resolve('', 'Été à Paris', static fn (string $s): bool => false), 'ete-a-paris', 'derived accented slug');
    $threw = false;
    try {
        Slug::resolve('hello', 'Hello', static fn (string $s): bool => isset($existing[$s]));
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'explicit duplicate slug rejected');
    $threw = false;
    try {
        Slug::resolve('', '!!!', static fn (string $s): bool => false);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'empty normalised slug rejected');
    $long = str_repeat('a', 80);
    $suffixed = Slug::resolve('', $long, static fn (string $s): bool => $s === $long);
    eq(strlen($suffixed), 80, 'suffix fits within 80-character cap');
    ok(str_ends_with($suffixed, '-2'), 'long colliding slug gets -2 suffix');
});

test('rich text sanitisation', static function (): void {
    $html = '<p onclick="evil()">Hello <a href="javascript:alert(1)">bad</a> <a href="https://example.com">good</a> '
        . '<img src="http://example.com/a.png" onerror="x()"><img src="data:image/png;base64,AA"></p>'
        . '<script>alert(1)</script><iframe src="https://evil"></iframe><strong>Bold</strong>';
    $out = RichText::sanitize($html);
    notContains($out, '<script', 'script element stripped');
    notContains($out, 'onclick', 'onclick attribute stripped');
    notContains($out, 'onerror', 'onerror attribute stripped');
    notContains($out, 'javascript:', 'javascript url stripped');
    notContains($out, '<iframe', 'iframe stripped');
    notContains($out, 'data:image', 'data url stripped');
    contains($out, 'https://example.com', 'https link preserved');
    contains($out, '<strong>Bold</strong>', 'allowed tag preserved');
    contains($out, '<p', 'paragraph preserved');
    eq(RichText::sanitize(''), '', 'empty input returns empty');
    $malformed = RichText::sanitize('<p>unclosed <b>bold');
    ok(!str_contains($malformed, '<script'), 'malformed input sanitised fail-closed');
});

test('translations facade, fallback, cache and safe save', static function () use ($root): void {
    $tmp = sys_get_temp_dir() . '/blogcms-tr-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmp, 0755, true);
    copy($root . '/lang/fr.php', $tmp . '/fr.php');
    copy($root . '/lang/en.php', $tmp . '/en.php');
    $cache = new ArrayTranslationCache();
    $t = new Translations($tmp, $cache);
    eq($t->get('site_title', 'fr'), 'Blog CMS', 'French translation loaded');
    eq($t->get('site_title', 'en'), 'Blog CMS', 'English translation loaded');
    eq($t->get('unknown_key', 'fr'), 'unknown_key', 'missing key falls back to key name');
    // missing key in requested locale falls back to other locale
    $en = include $tmp . '/en.php';
    $en['fallback_only'] = 'Fallback EN';
    file_put_contents($tmp . '/en.php', "<?php return " . var_export($en, true) . ";\n");
    $cache->delete('blogcms.lang.en');
    eq($t->get('fallback_only', 'fr'), 'Fallback EN', 'missing locale key falls back to other locale');
    // cache invalidation: after warming, direct file change is not seen until cache deleted
    $cache->delete('blogcms.lang.fr');
    $fr = include $tmp . '/fr.php';
    $fr['cached_key'] = 'Before';
    file_put_contents($tmp . '/fr.php', "<?php return " . var_export($fr, true) . ";\n");
    $cache->delete('blogcms.lang.fr');
    eq($t->get('cached_key', 'fr'), 'Before', 'cache warmed before save');
    $t->save('fr', ['cached_key' => "L'article <?php echo \"x\"; ?>", 'invalid key!' => 'ignored']);
    eq($t->get('cached_key', 'fr'), "L'article <?php echo \"x\"; ?>", 'edited value round-trips with quotes and PHP syntax, cache invalidated');
    $reloaded = include $tmp . '/fr.php';
    ok(!array_key_exists('invalid key!', $reloaded), 'invalid translation key rejected');
    ok(is_string($reloaded['cached_key']) && str_contains($reloaded['cached_key'], '<?php'), 'language file stored as literal data');
    // missing/corrupt file degrades to empty map and is not cached
    $t2 = new Translations($tmp . '/missing', new ArrayTranslationCache());
    eq($t2->all('fr'), [], 'missing language file yields empty map');
    $corruptDir = $tmp . '/corrupt';
    mkdir($corruptDir, 0755, true);
    file_put_contents($corruptDir . '/fr.php', "<?php return [;\n");
    $c3 = new ArrayTranslationCache();
    $t3 = new Translations($corruptDir, $c3);
    eq($t3->all('fr'), [], 'corrupt language file degrades to empty map');
    eq($c3->get('blogcms.lang.fr'), null, 'failed language load is not cached');
    rmTree($tmp);
});

test('locales are autodetected from lang files', static function (): void {
    $tmp = sys_get_temp_dir() . '/blogcms-dynlang-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmp, 0755, true);
    file_put_contents($tmp . '/fr.php', "<?php return " . var_export(['language_name' => 'Français', 'site_title' => 'Blog FR', 'only_fr' => 'FR val'], true) . ";\n");
    file_put_contents($tmp . '/en.php', "<?php return " . var_export(['language_name' => 'English', 'site_title' => 'Blog EN'], true) . ";\n");
    file_put_contents($tmp . '/de.php', "<?php return " . var_export(['language_name' => 'Deutsch', 'site_title' => 'Blog DE'], true) . ";\n");
    file_put_contents($tmp . '/notes.txt', 'ignored');
    $t = new Translations($tmp, new ArrayTranslationCache());
    eq($t->locales(), ['de', 'en', 'fr'], 'locales detected from lang/*.php files');
    eq($t->defaultLocale(), 'fr', 'French preferred default when present');
    eq($t->normalizeLocale('de'), 'de', 'detected locale accepted');
    eq($t->normalizeLocale('xx'), 'fr', 'unknown locale falls back to default');
    eq($t->normalizeLocale('../storage/secrets'), 'fr', 'traversal locale falls back to default');
    eq($t->label('de'), 'Deutsch', 'language label from language_name');
    eq($t->label('zz'), 'ZZ', 'missing label falls back to uppercase code');
    eq($t->get('site_title', 'de'), 'Blog DE', 'German translation loads');
    eq($t->get('only_fr', 'de'), 'FR val', 'missing key falls back to default locale');
    eq($t->get('missing_key', 'de'), 'missing_key', 'missing key falls back to key name');
    ok(in_array('only_fr', $t->keys(), true), 'keys merge all detected locales');
    $t->save('de', ['site_title' => 'Blog DE Neu']);
    eq($t->get('site_title', 'de'), 'Blog DE Neu', 'editing a detected locale works');
    $threw = false;
    try {
        $t->save('zz', ['site_title' => 'x']);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'saving an undetected locale rejected');
    $threw = false;
    try {
        $t->save('../storage/evil', ['site_title' => 'x']);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'saving a traversal locale rejected');
    unlink($tmp . '/fr.php');
    $t2 = new Translations($tmp, new ArrayTranslationCache());
    eq($t2->locales(), ['de', 'en'], 'removing a language file removes it from detected locales');
    eq($t2->defaultLocale(), 'de', 'default falls back to first detected locale when fr absent');
    rmTree($tmp);
});

test('APCu translation cache adapter', static function () use ($root): void {
    $code = 'require ' . var_export($root . '/vendor/autoload.php', true) . ';'
        . '$c = new BlogCms\ApcuTranslationCache();'
        . '$c->set("k", ["a" => "b"], 60);'
        . '$v = $c->get("k");'
        . '$c->delete("k");'
        . '$after = $c->get("k");'
        . 'echo ($v === ["a" => "b"] && $after === null) ? "APCU-OK" : "APCU-BAD";';
    $cmd = [PHP_BINARY, '-d', 'apc.enable_cli=1', '-r', $code];
    $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($proc);
    eq($rc, 0, 'APCu subprocess exit 0 (' . trim((string) $err) . ')');
    eq($out, 'APCU-OK', 'APCu cache store/get/delete works');
});

test('hcaptcha verifier failure paths', static function (): void {
    $pass = new HcaptchaVerifier('secret', 'http://example.invalid', 1, static fn (): string => '{"success":true}');
    ok($pass->verify('token', '127.0.0.1'), 'valid verdict accepted');
    $fail = new HcaptchaVerifier('secret', 'http://example.invalid', 1, static fn (): string => '{"success":false}');
    ok(!$fail->verify('token', '127.0.0.1'), 'failed verdict rejected');
    $err = new HcaptchaVerifier('secret', 'http://example.invalid', 1, static function (): string {
        throw new RuntimeException('transport down');
    });
    ok(!$err->verify('token', '127.0.0.1'), 'transport exception rejected');
    $noSecret = new HcaptchaVerifier('', 'http://example.invalid', 1, static fn (): string => '{"success":true}');
    ok(!$noSecret->verify('token', '127.0.0.1'), 'missing secret rejected');
    $noToken = new HcaptchaVerifier('secret', 'http://example.invalid', 1, static fn (): string => '{"success":true}');
    ok(!$noToken->verify('', '127.0.0.1'), 'missing token rejected');
    $badJson = new HcaptchaVerifier('secret', 'http://example.invalid', 1, static fn (): string => 'not-json');
    ok(!$badJson->verify('token', '127.0.0.1'), 'malformed response rejected');
    $transportFail = new HcaptchaVerifier('secret', 'http://127.0.0.1:9/siteverify', 1);
    ok(!$transportFail->verify('token', '127.0.0.1'), 'real curl transport failure rejected');
});

test('category repository closure table', static function () use ($root): void {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo->exec((string) file_get_contents($root . '/config/init.sql'));
    $db = new Database($pdo);
    $repo = new CategoryRepository($db);
    $rootId = $repo->create('Root', 'root-test', null);
    $childId = $repo->create('Child', 'child-test', $rootId);
    $grandId = $repo->create('Grand', 'grand-test', $childId);
    $crumbs = array_map(static fn (array $r): string => (string) $r['slug'], $repo->breadcrumbs($grandId));
    eq($crumbs, ['root-test', 'child-test', 'grand-test'], 'breadcrumbs root first, self last');
    $threw = false;
    try {
        $repo->update($rootId, 'Root', 'root-test', $grandId);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'moving category under own descendant rejected');
    eq(count($repo->breadcrumbs($grandId)), 3, 'closure unchanged after rejected cycle move');
    // move child (with grand) under a new root
    $root2 = $repo->create('Root2', 'root2-test', null);
    $repo->update($childId, 'Child', 'child-test', $root2);
    $crumbs = array_map(static fn (array $r): string => (string) $r['slug'], $repo->breadcrumbs($grandId));
    eq($crumbs, ['root2-test', 'child-test', 'grand-test'], 'breadcrumbs updated after subtree move');
    $threw = false;
    try {
        $repo->delete($root2);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'deleting category with children refused');
    // delete grand and child, then root2 is empty and deletable
    $repo->delete($grandId);
    $repo->delete($childId);
    $repo->delete($root2);
    eq($repo->find($root2), null, 'empty category deleted');
    $repo->delete($rootId);
    eq($pdo->query('SELECT COUNT(*) AS c FROM category_closure WHERE descendant_id = ' . (int) $grandId)->fetch()['c'], 0, 'closure rows removed with category');
    $threw = false;
    try {
        $repo->create('Orphan', 'orphan', 9999);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'unknown parent rejected');
});

test('session handler retention', static function () use ($root): void {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $db = new Database($pdo);
    $handler = new BlogCms\DbSessionHandler($db, 60);
    $handler->write('old-session', 'data', );
    $pdo->exec("UPDATE sessions SET last_activity = " . (time() - 120) . " WHERE id = 'old-session'");
    eq($handler->read('old-session'), '', 'expired session reads empty');
    eq((int) $pdo->query("SELECT COUNT(*) FROM sessions WHERE id = 'old-session'")->fetchColumn(), 0, 'expired session row deleted lazily');
    $handler->write('fresh-session', 'data');
    eq($handler->read('fresh-session'), 'data', 'fresh session reads data');
});

test('article and comment repository', static function () use ($root): void {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo->exec((string) file_get_contents($root . '/config/init.sql'));
    $db = new Database($pdo);
    $articles = new ArticleRepository($db);
    $comments = new CommentRepository($db);
    $id = $articles->create(1, 'Unit Article', 'unit-article', '<p>x</p>');
    $comments->create($id, 'Alice', 'alice@example.com', 'Hello');
    eq(count($comments->forArticle($id)), 1, 'comment created');
    $articles->delete($id);
    eq($articles->find($id), null, 'article deleted');
    eq(count($comments->forArticle($id)), 0, 'article deletion cascades comments');
});

test('database query failure mapping (busy and unique)', static function () use ($root): void {
    $tmp = sys_get_temp_dir() . '/blogcms-busy-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmp, 0700, true);
    $path = $tmp . '/db.sqlite';
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo->exec((string) file_get_contents($root . '/config/init.sql'));
    $db = new Database($pdo);
    $threw = false;
    try {
        $db->execute('INSERT INTO categories (parent_id, name, slug, created_at, updated_at) VALUES (NULL, ?, ?, ?, ?)', ['Dup', 'actualites', 'now', 'now']);
    } catch (ValidationException) {
        $threw = true;
    }
    ok($threw, 'unique constraint violation maps to ValidationException');
    $pdo->exec('PRAGMA busy_timeout = 100');
    $lock = new PDO('sqlite:' . $path);
    $lock->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $lock->exec('BEGIN IMMEDIATE');
    $threw = false;
    try {
        $db->execute('INSERT INTO settings (key, value) VALUES (?, ?)', ['busy_key', 'v']);
    } catch (BlogCms\ServiceUnavailableException) {
        $threw = true;
    }
    $lock->exec('ROLLBACK');
    ok($threw, 'SQLite busy timeout maps to ServiceUnavailableException');
    rmTree($tmp);
});

test('database config writer and connection errors', static function () use ($root): void {
    $tmp = sys_get_temp_dir() . '/blogcms-db-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmp, 0700, true);
    mkdir($tmp . '/storage', 0700, true);
    putenv('CWF_DB_CONFIG=' . $tmp . '/storage/database.php');
    putenv('CWF_STORAGE_DIR=' . $tmp . '/storage');
    $config = new Config($root);
    $writer = new DatabaseConfigWriter($config);
    $writer->save(['driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'blog', 'user' => 'u', 'password' => 'pw']);
    $file = $tmp . '/storage/database.php';
    ok(is_file($file), 'database config file written');
    eq(fileperms($file) & 0777, 0600, 'database config file 0600');
    eq(fileperms(dirname($file)) & 0777, 0700, 'database config directory 0700');
    $saved = (new DataFile($file, 0600, 0700))->read();
    eq($saved['driver'], 'mariadb', 'mariadb driver saved');
    eq($saved['password'], 'pw', 'db password saved');
    $writer->save(['driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'blog', 'user' => 'u', 'password' => '']);
    eq((new DataFile($file, 0600, 0700))->read()['password'], 'pw', 'empty password keeps stored value');
    $threw = false;
    $msg = '';
    try {
        Database::connect($config);
    } catch (DatabaseException $e) {
        $threw = true;
        $msg = $e->getMessage();
    }
    ok($threw, 'unreachable MariaDB throws DatabaseException');
    contains($msg, $file, 'MariaDB error names config file');
    contains($msg, 'MariaDB', 'MariaDB error says MariaDB');
    // corrupt database config file yields actionable error naming the file
    file_put_contents($file, "<?php return [;\n");
    chmod($file, 0600);
    $threw = false;
    $cmsg = '';
    try {
        Database::connect($config);
    } catch (DatabaseException $e) {
        $threw = true;
        $cmsg = $e->getMessage();
    }
    ok($threw, 'corrupt database config throws DatabaseException');
    contains($cmsg, $file, 'corrupt config error names config file');
    contains($cmsg, 'configuration', 'corrupt config error explains recovery');
    // unknown driver yields actionable error naming config file
    (new DataFile($file, 0600, 0700))->write(['driver' => 'oracle', 'host' => 'x']);
    $threw = false;
    $dmsg = '';
    try {
        Database::connect($config);
    } catch (DatabaseException $e) {
        $threw = true;
        $dmsg = $e->getMessage();
    }
    ok($threw, 'unknown database driver throws DatabaseException');
    contains($dmsg, 'oracle', 'unknown driver error names driver');
    contains($dmsg, $file, 'unknown driver error names config file');
    // missing sqlite database
    putenv('CWF_DB_CONFIG=' . $tmp . '/storage/missing.php');
    putenv('CWF_STORAGE_DIR=' . $tmp . '/empty-storage');
    $cfg2 = new Config($root);
    $threw = false;
    $msg = '';
    try {
        Database::connect($cfg2);
    } catch (DatabaseException $e) {
        $threw = true;
        $msg = $e->getMessage();
    }
    ok($threw, 'missing SQLite DB throws DatabaseException');
    contains($msg, 'missing.php', 'missing DB error names config file');
    contains($msg, 'schema.sql', 'missing DB error names initialisation recovery');
    // restore
    putenv('CWF_DB_CONFIG');
    putenv('CWF_STORAGE_DIR');
    rmTree($tmp);
});

test('database init CLI and permissions', static function () use ($root): void {
    $tmp = sys_get_temp_dir() . '/blogcms-init-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmp, 0700, true);
    $cfg = $tmp . '/storage/database.php';
    $env = array_merge(getenv(), [
        'APP_ENV' => 'test',
        'CWF_DB_CONFIG' => $cfg,
        'CWF_STORAGE_DIR' => $tmp . '/storage',
        'CWF_SECRETS_FILE' => $tmp . '/storage/secrets.php',
        'CWF_LANG_DIR' => $tmp . '/lang',
    ]);
    $proc = proc_open([PHP_BINARY, $root . '/bin/db-init.php', 'sqlite'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($proc);
    eq($rc, 0, 'bin/db-init exits 0 (' . trim((string) $out . (string) $err) . ')');
    ok(is_file($cfg), 'bin/db-init wrote database config');
    eq(fileperms($cfg) & 0777, 0600, 'bin/db-init config is 0600');
    $dbPath = $tmp . '/storage/database.sqlite';
    ok(is_file($dbPath), 'bin/db-init created SQLite db');
    eq(fileperms($dbPath) & 0777, 0600, 'SQLite database is 0600');
    eq((int) (new PDO('sqlite:' . $dbPath))->query('SELECT COUNT(*) FROM users')->fetchColumn(), 1, 'seed admin user present');
    // Re-run without --force refused; with --force reinitialises.
    $proc2 = proc_open([PHP_BINARY, $root . '/bin/db-init.php', 'sqlite'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2, $root, $env);
    stream_get_contents($pipes2[1]);
    stream_get_contents($pipes2[2]);
    fclose($pipes2[1]);
    fclose($pipes2[2]);
    eq(proc_close($proc2), 3, 're-running db-init on existing DB is refused without --force');
    $proc3 = proc_open([PHP_BINARY, $root . '/bin/db-init.php', 'sqlite', '--force'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes3, $root, $env);
    stream_get_contents($pipes3[1]);
    stream_get_contents($pipes3[2]);
    fclose($pipes3[1]);
    fclose($pipes3[2]);
    eq(proc_close($proc3), 0, 'db-init --force reinitialises');
    rmTree($tmp);
});

test('APP_ENV closed-set behaviour', static function () use ($root): void {
    $code = 'require ' . var_export($root . '/vendor/autoload.php', true) . ';'
        . 'putenv("APP_ENV=prod"); $c = new BlogCms\Config(' . var_export($root, true) . ');'
        . 'putenv("CWF_DB_CONFIG=/tmp/should-be-ignored.php"); $prodPath = $c->databaseConfigPath();'
        . 'putenv("APP_ENV=test"); putenv("CWF_DB_CONFIG=/tmp/../etc/evil.php");'
        . '$refused = false; try { (new BlogCms\Config(' . var_export($root, true) . '))->databaseConfigPath(); } catch (InvalidArgumentException) { $refused = true; }'
        . 'putenv("APP_ENV=development"); $d = new BlogCms\Config(' . var_export($root, true) . ');'
        . 'echo ($c->isProduction() && !$c->isTest() && !$c->debug() && $d->debug() && !$d->isProduction()'
        . ' && $prodPath === ' . var_export($root . '/storage/database.php', true) . ' && $refused) ? "ENV-OK" : "ENV-BAD";';
    $proc = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    eq($out, 'ENV-OK', 'unknown APP_ENV behaves as production, development enables debug (' . trim((string) $err) . ')');
});

// ---------------------------------------------------------------------------
// HTTP integration tests (primary test server)
// ---------------------------------------------------------------------------

$state = makeState($root);
$primary = startServer($root, $state['tmp'], [], 'primary');
$client = new Client($primary['base'], $state['tmp'], 'anon');
$pdo = dbPdo($state['dbPath']);

test('public pages and shell/fragment contract', static function () use ($client): void {
    [$s, $h, $b] = $client->get('/');
    eq($s, 200, 'GET / 200');
    contains($b, '<!DOCTYPE html>', 'full shell has doctype');
    contains($b, 'mu.min.js', 'shell loads mu.min.js');
    contains($b, 'mu-setup.js', 'shell loads mu-setup.js');
    contains($b, 'oat.min.css', 'shell loads oat.ink');
    contains($b, 'Derniers articles', 'default locale is French');
    contains($b, 'href="/admin/login?lang=fr" mu-disabled', 'admin links opt out of SPA interception');
    contains($b, 'app.js', 'shell loads app.js native-navigation guard');
    [$s, $h, $b2] = $client->get('/', ['X-Requested-With: XMLHttpRequest']);
    eq($s, 200, 'fragment GET / 200');
    contains($b2, '<div id="app">', 'fragment contains app container');
    notContains($b2, '<!DOCTYPE html>', 'fragment is not full document');
    contains($b2, '<title>', 'fragment contains title');
    [$s, $h, $b] = $client->get('/?lang=en');
    contains($b, 'Latest articles', 'English locale renders');
    [$s, $h, $b] = $client->get('/?lang=../storage/secrets');
    eq($s, 200, 'traversal-shaped locale falls back safely');
    contains($b, 'Derniers articles', 'traversal-shaped locale falls back to French');
    [$s, $h, $b] = $client->get('/category/developpement-web?lang=fr');
    eq($s, 200, 'category page 200');
    contains($b, 'Actualités', 'breadcrumb root present');
    contains($b, 'Technologie', 'breadcrumb ancestor present');
    contains($b, 'Développement web', 'breadcrumb self present');
    contains($b, 'Bienvenue sur le Blog CMS', 'category lists article');
    [$s, $h, $b] = $client->get('/article/bienvenue-blog-cms?lang=fr');
    eq($s, 200, 'article page 200');
    contains($b, 'Bienvenue sur ce blog', 'article body rendered');
    contains($b, 'Ajouter un commentaire', 'comment form visible');
    [$s, $h, $b] = $client->get('/article/does-not-exist');
    eq($s, 404, 'missing article 404');
    [$s, $h, $b] = $client->post('/article/does-not-exist/comment?lang=fr', [
        'author_name' => 'A', 'author_email' => '', 'body' => 'x', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 404, 'comment on unknown article slug 404');
    contains($b, '<!DOCTYPE html>', '404 without XHR returns shell');
    [$s, $h, $b] = $client->get('/article/does-not-exist', ['X-Requested-With: XMLHttpRequest']);
    eq($s, 404, 'missing article XHR 404');
    contains($b, '<div id="app">', '404 XHR returns fragment shape');
    notContains($b, '<!DOCTYPE html>', '404 XHR is fragment');
});

test('static assets and blocked private paths', static function () use ($client, $state): void {
    foreach (['/assets/oat.min.css', '/assets/oat.min.js', '/assets/mu.min.js', '/assets/mu-setup.js', '/assets/app.css', '/assets/app.js', '/assets/trix.js', '/assets/trix.css'] as $asset) {
        [$s, $h, $b] = $client->get($asset);
        eq($s, 200, "asset $asset served");
        ok(strlen($b) > 0, "asset $asset non-empty");
    }
    foreach ([
        '/config/schema.sql', '/config/init.sql', '/config/schema.mariadb.sql', '/src/Database.php',
        '/templates/public/layout.php', '/storage/database.sqlite', '/storage/database.php',
        '/.git/config', '/implementation-guide/README.md', '/AGENTS.md', '/CLAUDE.md',
        '/composer.json', '/docker-compose.yml', '/Dockerfile', '/Caddyfile', '/tests/run.php',
        '/bin/db-init.php', '/vendor/autoload.php', '/lang/fr.php', '/lang/en.php', '/README.md',
    ] as $path) {
        [$s, $h, $b] = $client->get($path);
        eq($s, 404, "blocked path $path returns 404");
    }
});

test('session cookie hardening and login redirect', static function () use ($client): void {
    $c = new Client($client->base, sys_get_temp_dir() . '/blogcms-test-http-' . getmypid(), 'cookies-' . bin2hex(random_bytes(3)));
    // ensure temp dir for cookie file
    [$s, $h, $b] = $c->get('/admin/login', ['X-Forwarded-Proto: https']);
    eq($s, 200, 'login page 200');
    contains(strtolower($h), 'set-cookie:', 'login page sets session cookie');
    contains($h, 'HttpOnly', 'session cookie HttpOnly');
    contains($h, 'SameSite=Lax', 'session cookie SameSite=Lax');
    ok((bool) preg_match('/;\s*secure\b/i', $h), 'session cookie Secure over HTTPS');
    [$s, $h2, $b2] = $c->get('/admin');
    eq($s, 303, 'unauthenticated admin redirects');
    contains($h2, 'Location: /admin/login', 'redirect points to login');
});


test('admin login works and wrong logins are generic', static function () use ($primary, $state, $client, $pdo): void {
    $hash = (string) $pdo->query("SELECT password_hash FROM users WHERE username = 'admin'")->fetchColumn();
    ok(str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2'), 'admin password stored hashed');
    notContains($hash, 'admin123', 'plaintext password not stored');
    ok(password_verify('admin123', $hash), 'seed password verifies against hash');
    $badUser = new Client($primary['base'], $state['tmp'], 'baduser');
    [$s, $h, $b] = loginClient($badUser, 'nobody', 'wrong');
    eq($s, 401, 'unknown user login 401');
    $generic1 = contains($b, 'invalide', 'generic error shown for unknown user');
    $badPass = new Client($primary['base'], $state['tmp'], 'badpass');
    [$s, $h, $b] = loginClient($badPass, 'admin', 'wrong');
    eq($s, 401, 'wrong password login 401');
    contains($b, 'invalide', 'same generic error for wrong password');
    $admin = new Client($primary['base'], $state['tmp'], 'admin');
    [$s, $h, $b] = loginClient($admin);
    eq($s, 303, 'admin login redirects');
    contains($h, 'Location: /admin', 'login redirect to dashboard');
    contains(strtolower($h), 'set-cookie:', 'login regenerates session cookie');
    contains($h, 'HttpOnly', 'new session cookie HttpOnly');
    contains($h, 'SameSite=Lax', 'new session cookie SameSite=Lax');
    [$s, $h, $b] = $admin->get('/admin?lang=fr');
    eq($s, 200, 'dashboard 200');
    contains($b, 'Tableau de bord', 'dashboard rendered');
    $GLOBALS['adminClient'] = $admin;
});

test('CSRF protection rejects missing/wrong tokens without state change', static function () use ($state, $pdo, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    $before = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    [$s, $h, $b] = $admin->get('/admin/categories/new?lang=fr');
    $csrf = csrfFrom($b);
    [$s, $h, $b] = $admin->post('/admin/categories', ['name' => 'NoCsrf', 'slug' => 'no-csrf', 'parent_id' => '']);
    eq($s, 403, 'POST without CSRF token returns 403');
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => 'wrong', 'name' => 'WrongCsrf', 'slug' => 'wrong-csrf', 'parent_id' => '']);
    eq($s, 403, 'POST with wrong CSRF token returns 403');
    contains($b, 'Error 403', 'CSRF rejection renders friendly error page');
    eq((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(), $before, 'no category created by rejected CSRF requests');
    // unauthenticated admin POST with a login-page CSRF token redirects to login with no write
    $guest = new Client($primary['base'], $state['tmp'], 'guest-csrf');
    [$s, $h, $b] = $guest->get('/admin/login');
    $guestCsrf = csrfFrom($b);
    [$s, $h, $b] = $guest->post('/admin/categories', ['_csrf' => $guestCsrf, 'name' => 'GuestCat', 'slug' => 'guest-cat', 'parent_id' => '']);
    eq($s, 303, 'unauthenticated admin POST redirects to login');
    contains($h, 'Location: /admin/login', 'unauthenticated admin POST redirect target');
    eq((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(), $before, 'unauthenticated admin POST wrote nothing');
    $GLOBALS['csrf'] = $csrf;
});

test('category CRUD over HTTP with validation and breadcrumbs', static function () use ($pdo, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => $csrf, 'name' => 'Categorie Test', 'slug' => '', 'parent_id' => '']);
    eq($s, 303, 'create root category redirects');
    $rootId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'categorie-test'")->fetchColumn();
    ok($rootId > 0, 'root category created with derived slug');
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => $csrf, 'name' => 'Enfant', 'slug' => 'enfant-test', 'parent_id' => (string) $rootId]);
    eq($s, 303, 'create child redirects');
    $childId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'enfant-test'")->fetchColumn();
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => $csrf, 'name' => 'Petit Enfant', 'slug' => 'petit-enfant-test', 'parent_id' => (string) $childId]);
    eq($s, 303, 'create grandchild redirects');
    $grandId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'petit-enfant-test'")->fetchColumn();
    $anon = new Client($primary['base'], dirname($admin->lastHead) ?: sys_get_temp_dir(), 'anon-cat');
    $anon = new Client($primary['base'], sys_get_temp_dir(), 'anon-' . bin2hex(random_bytes(3)));
    [$s, $h, $b] = $anon->get('/category/petit-enfant-test?lang=fr');
    eq($s, 200, '3-level category public page 200');
    contains($b, 'Categorie Test', 'root breadcrumb');
    contains($b, 'Enfant', 'middle breadcrumb');
    contains($b, 'Petit Enfant', 'self breadcrumb');
    // duplicate explicit slug rejected
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => $csrf, 'name' => 'Dup', 'slug' => 'enfant-test', 'parent_id' => '']);
    eq($s, 422, 'duplicate explicit category slug 422');
    // empty name rejected
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => $csrf, 'name' => '', 'slug' => 'empty-name', 'parent_id' => '']);
    eq($s, 422, 'empty category name 422');
    // unknown parent rejected
    [$s, $h, $b] = $admin->post('/admin/categories', ['_csrf' => $csrf, 'name' => 'Orphan', 'slug' => 'orphan-http', 'parent_id' => '99999']);
    eq($s, 422, 'unknown parent category 422');
    // cycle move rejected
    [$s, $h, $b] = $admin->post('/admin/categories/' . $rootId, ['_csrf' => $csrf, 'name' => 'Categorie Test', 'slug' => 'categorie-test', 'parent_id' => (string) $grandId]);
    eq($s, 422, 'move category under descendant 422');
    eq((int) $pdo->query('SELECT COUNT(*) FROM category_closure WHERE descendant_id = ' . $grandId)->fetchColumn(), 3, 'closure unchanged after rejected move');
    // delete non-empty refused
    [$s, $h, $b] = $admin->post('/admin/categories/' . $rootId . '/delete', ['_csrf' => $csrf]);
    eq($s, 303, 'delete non-empty redirects with flash error');
    ok($pdo->query('SELECT id FROM categories WHERE id = ' . $rootId)->fetchColumn() !== false, 'non-empty category still exists');
    // cleanup leaf then delete chain
    $admin->post('/admin/categories/' . $grandId . '/delete', ['_csrf' => $csrf]);
    $admin->post('/admin/categories/' . $childId . '/delete', ['_csrf' => $csrf]);
    [$s, $h, $b] = $admin->post('/admin/categories/' . $rootId . '/delete', ['_csrf' => $csrf]);
    eq($s, 303, 'delete empty redirects');
    ok($pdo->query('SELECT id FROM categories WHERE id = ' . $rootId)->fetchColumn() === false, 'empty category deleted');
    // unknown admin ids return 404 and do not write
    [$s, $h, $b] = $admin->get('/admin/categories/99999/edit?lang=fr');
    eq($s, 404, 'unknown category edit id 404');
    $beforeCats = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    [$s, $h, $b] = $admin->post('/admin/categories/99999', ['_csrf' => $csrf, 'name' => 'Ghost', 'slug' => 'ghost', 'parent_id' => '']);
    eq($s, 404, 'unknown category update id 404');
    [$s, $h, $b] = $admin->post('/admin/articles/99999', ['_csrf' => $csrf, 'title' => 'Ghost', 'slug' => 'ghost', 'category_id' => '1', 'body' => '<p>x</p>']);
    eq($s, 404, 'unknown article update id 404');
    [$s, $h, $b] = $admin->post('/admin/articles/99999/delete', ['_csrf' => $csrf]);
    eq($s, 404, 'unknown article delete id 404');
    eq((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(), $beforeCats, 'unknown id writes nothing');
});

test('article CRUD, Trix form, slugs and sanitisation', static function () use ($pdo, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $catId = (int) $pdo->query("SELECT id FROM categories WHERE slug = 'developpement-web'")->fetchColumn();
    [$s, $h, $b] = $admin->get('/admin/articles/new?lang=fr');
    eq($s, 200, 'new article form 200');
    contains($b, 'trix-editor', 'Trix editor element present');
    contains($b, 'trix.js', 'Trix JS asset linked');
    contains($b, 'trix.css', 'Trix CSS asset linked');
    contains($b, '<input id="body" type="hidden" name="body"', 'hidden input bound for Trix');
    $body = '<p onclick="evil()">Hello <a href="javascript:alert(1)">bad</a> <a href="https://example.com">good</a></p>'
        . '<script>alert(1)</script><img src="http://example.com/a.png" onerror="x()"><strong>Strong</strong>';
    [$s, $h, $b] = $admin->post('/admin/articles', [
        '_csrf' => $csrf, 'title' => 'Article Test', 'slug' => 'article-test', 'category_id' => (string) $catId, 'body' => $body,
    ]);
    eq($s, 303, 'create article redirects');
    $row = $pdo->query("SELECT * FROM articles WHERE slug = 'article-test'")->fetch();
    ok(is_array($row), 'article stored');
    notContains((string) $row['body_html'], '<script', 'script stripped on save');
    notContains((string) $row['body_html'], 'onclick', 'onclick stripped on save');
    notContains((string) $row['body_html'], 'onerror', 'onerror stripped on save');
    notContains((string) $row['body_html'], 'javascript:', 'javascript url stripped on save');
    contains((string) $row['body_html'], 'https://example.com', 'safe link kept on save');
    $anon = new Client($primary['base'], sys_get_temp_dir(), 'anon-art-' . bin2hex(random_bytes(3)));
    [$s, $h, $b] = $anon->get('/article/article-test?lang=fr');
    eq($s, 200, 'created article public page 200');
    contains($b, 'Article Test', 'article title rendered');
    notContains($b, '<script>alert(1)', 'script not rendered');
    notContains($b, 'onclick="evil', 'event handler not rendered');
    contains($b, '<strong>Strong</strong>', 'allowed rich text preserved');
    [$s, $h, $b] = $anon->get('/category/developpement-web?lang=fr');
    contains($b, 'Article Test', 'article listed on category page');
    // explicit duplicate slug rejected
    [$s, $h, $b] = $admin->post('/admin/articles', [
        '_csrf' => $csrf, 'title' => 'Dup', 'slug' => 'article-test', 'category_id' => (string) $catId, 'body' => '<p>x</p>',
    ]);
    eq($s, 422, 'duplicate explicit article slug 422');
    // derived collision suffix
    [$s, $h, $b] = $admin->post('/admin/articles', [
        '_csrf' => $csrf, 'title' => 'Article Test', 'slug' => '', 'category_id' => (string) $catId, 'body' => '<p>second</p>',
    ]);
    eq($s, 303, 'derived slug collision redirects');
    ok($pdo->query("SELECT id FROM articles WHERE slug = 'article-test-2'")->fetchColumn() !== false, 'derived collision got -2 suffix');
    // accented title normalisation
    [$s, $h, $b] = $admin->post('/admin/articles', [
        '_csrf' => $csrf, 'title' => 'Été à Paris', 'slug' => '', 'category_id' => (string) $catId, 'body' => '<p>été</p>',
    ]);
    eq($s, 303, 'accented title article redirects');
    ok($pdo->query("SELECT id FROM articles WHERE slug = 'ete-a-paris'")->fetchColumn() !== false, 'accented title slug normalised');
    // missing/unknown category rejected
    $before = (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
    [$s, $h, $b] = $admin->post('/admin/articles', [
        '_csrf' => $csrf, 'title' => 'No Cat', 'slug' => 'no-cat', 'category_id' => '99999', 'body' => '<p>x</p>',
    ]);
    eq($s, 422, 'unknown article category 422');
    eq((int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(), $before, 'no article written on invalid category');
    // delete article cascades comments
    $articleId = (int) $pdo->query("SELECT id FROM articles WHERE slug = 'article-test'")->fetchColumn();
    $pdo->exec("INSERT INTO comments (article_id, author_name, author_email, body, created_at) VALUES ($articleId, 'A', NULL, 'x', '2026-01-01 00:00:00')");
    [$s, $h, $b] = $admin->post('/admin/articles/' . $articleId . '/delete', ['_csrf' => $csrf]);
    eq($s, 303, 'delete article redirects');
    eq((int) $pdo->query('SELECT COUNT(*) FROM comments WHERE article_id = ' . $articleId)->fetchColumn(), 0, 'article deletion removed comments');
    $GLOBALS['testArticleId'] = (int) $pdo->query("SELECT id FROM articles WHERE slug = 'ete-a-paris'")->fetchColumn();
});

test('comments: validation, unconfigured CAPTCHA, hCaptcha failure, test provider success', static function () use ($state, $pdo, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $anon = new Client($primary['base'], $state['tmp'], 'commenter');
    $slug = 'ete-a-paris';
    $count = (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
    // unconfigured provider rejects
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => 'Alice', 'author_email' => 'alice@example.com', 'body' => 'Hello there', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 422, 'comment with unconfigured CAPTCHA rejected');
    eq((int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(), $count, 'unconfigured CAPTCHA persisted nothing');
    // configure hCaptcha with keys: secret write-only
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'hcaptcha',
        'captcha_site_key' => 'site-key-123', 'captcha_secret' => 'super-secret-value',
        'db_driver' => 'sqlite',
    ]);
    eq($s, 303, 'save hcaptcha settings redirects');
    [$s, $h, $b] = $admin->get('/admin/settings?lang=fr');
    notContains($b, 'super-secret-value', 'CAPTCHA secret never echoed in admin HTML');
    contains($b, 'définie', 'CAPTCHA secret set indicator shown');
    $secretFile = $state['tmp'] . '/storage/secrets.php';
    ok(is_file($secretFile), 'secrets file created');
    eq(fileperms($secretFile) & 0777, 0600, 'secrets file is 0600');
    eq(fileperms(dirname($secretFile)) & 0777, 0700, 'secrets directory is 0700');
    contains((string) file_get_contents($secretFile), 'super-secret-value', 'secret stored outside web root');
    // hCaptcha transport failure -> rejected
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => 'Alice', 'author_email' => 'alice@example.com', 'body' => 'Hello there', 'h-captcha-response' => 'whatever',
    ]);
    eq($s, 422, 'hCaptcha transport failure rejects comment');
    eq((int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(), $count, 'failed hCaptcha persisted nothing');
    // switch to test provider (allowed in test mode)
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test',
        'captcha_site_key' => 'site-key-123', 'captcha_secret' => '', 'db_driver' => 'sqlite',
    ]);
    eq($s, 303, 'save test provider redirects');
    eq((string) $pdo->query("SELECT value FROM settings WHERE key = 'captcha_provider'")->fetchColumn(), 'test', 'test provider saved in test mode');
    // invalid fields rejected even with valid token
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => '', 'author_email' => 'alice@example.com', 'body' => 'Hello', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 422, 'empty author rejected');
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => 'Alice', 'author_email' => 'not-an-email', 'body' => 'Hello', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 422, 'invalid email rejected');
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => 'Alice', 'author_email' => '', 'body' => '', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 422, 'empty body rejected');
    eq((int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(), $count, 'invalid comment fields persisted nothing');
    // failing test token rejected
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => 'Alice', 'author_email' => '', 'body' => 'Hello', 'h-captcha-response' => 'bad',
    ]);
    eq($s, 422, 'failing test CAPTCHA token rejected');
    // passing token accepted
    [$s, $h, $b] = $anon->post('/article/' . $slug . '/comment?lang=fr', [
        'author_name' => 'Alice', 'author_email' => 'alice@example.com', 'body' => 'Hello from test', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 303, 'valid comment redirects');
    eq((int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(), $count + 1, 'valid comment persisted');
    [$s, $h, $b] = $anon->get('/article/' . $slug . '?lang=fr');
    contains($b, 'Hello from test', 'approved comment displayed immediately');
});

test('theme setting persists globally', static function () use ($primary, $state): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'dark', 'captcha_provider' => 'test', 'captcha_site_key' => '', 'captcha_secret' => '', 'db_driver' => 'sqlite',
    ]);
    eq($s, 303, 'theme save redirects');
    $anon = new Client($primary['base'], $state['tmp'], 'theme');
    [$s, $h, $b] = $anon->get('/');
    contains($b, 'data-theme="dark"', 'public page uses saved data-theme');
    contains($b, 'oat.min.css', 'oat.ink loaded');
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'bogus-theme', 'captcha_provider' => 'test', 'captcha_site_key' => '', 'captcha_secret' => '', 'db_driver' => 'sqlite',
    ]);
    eq($s, 422, 'unknown theme setting rejected');
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test', 'captcha_site_key' => '', 'captcha_secret' => '', 'db_driver' => 'sqlite',
    ]);
    eq($s, 303, 'theme restore redirects');
});

test('translations editable, cached, cached invalidation and safe storage', static function () use ($state, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $anon = new Client($primary['base'], $state['tmp'], 'trans');
    [$s, $h, $b] = $anon->get('/?lang=fr');
    contains($b, 'Derniers articles', 'warm translation cache with original value');
    [$s, $h, $b] = $admin->get('/admin/translations?lang=fr');
    eq($s, 200, 'translations admin page 200');
    contains($b, 'name="strings[latest_articles]"', 'translation fields rendered');
    [$s, $h, $b] = $admin->post('/admin/translations?lang=fr', [
        '_csrf' => $csrf, 'locale' => 'fr',
        'strings' => ['latest_articles' => 'Articles récents', 'site_title' => "L'article <?php echo 1; ?>"],
    ]);
    eq($s, 303, 'translation save redirects');
    [$s, $h, $b] = $anon->get('/?lang=fr');
    contains($b, 'Articles récents', 'edited translation served after cache invalidation');
    contains($b, 'L&#039;article &lt;?php echo 1; ?&gt;', 'translation with quote and PHP syntax escaped literally');
    notContains($b, "L'article <?php", 'PHP syntax not executed');
    $langFile = $state['tmp'] . '/lang/fr.php';
    $loaded = include $langFile;
    ok(is_array($loaded) && str_contains((string) $loaded['site_title'], '<?php echo 1; ?>'), 'language data file stored literally');
    // traversal-shaped admin locale must not write outside lang/
    $admin->post('/admin/translations?lang=fr', [
        '_csrf' => $csrf, 'locale' => '../storage/evil', 'strings' => ['site_title' => 'Evil'],
    ]);
    ok(!is_file($state['tmp'] . '/storage/evil.php'), 'traversal-shaped admin locale write refused');
    $loadedAfter = include $langFile;
    ok(($loadedAfter['site_title'] ?? '') === "L'article <?php echo 1; ?>", 'traversal-shaped admin locale did not overwrite another file');
    // restore
    $admin->post('/admin/translations?lang=fr', [
        '_csrf' => $csrf, 'locale' => 'fr', 'strings' => ['latest_articles' => 'Derniers articles', 'site_title' => 'Blog CMS'],
    ]);
    [$s, $h, $b] = $anon->get('/?lang=fr');
    contains($b, 'Derniers articles', 'translation restored');
});

test('settings page never exposes stored database password', static function () use ($state, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    $cfgFile = $state['tmp'] . '/storage/database.php';
    $current = (new DataFile($cfgFile, 0600, 0700))->read();
    $current['password'] = 'should-never-render';
    (new DataFile($cfgFile, 0600, 0700))->write($current);
    [$s, $h, $b] = $admin->get('/admin/settings?lang=fr');
    eq($s, 200, 'settings page loads with extra stored password key');
    notContains($b, 'should-never-render', 'settings page never echoes stored db password');
    (new DataFile($cfgFile, 0600, 0700))->write(['driver' => 'sqlite', 'sqlite_path' => $state['dbPath']]);
});

test('dynamic language switchers and admin translation editing for a new locale', static function () use ($state, $primary): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $deFile = $state['tmp'] . '/lang/de.php';
    file_put_contents($deFile, "<?php return " . var_export([
        'language_name' => 'Deutsch',
        'site_title' => 'Blog DE',
        'latest_articles' => 'Neueste Artikel',
    ], true) . ";\n");
    try {
        $anon = new Client($primary['base'], $state['tmp'], 'dynlang');
        [$s, $h, $b] = $anon->get('/?lang=de');
        eq($s, 200, 'new detected locale public page 200');
        contains($b, 'Neueste Artikel', 'new locale translation served');
        contains($b, 'Deutsch', 'language switcher label comes from detected lang file');
        contains($b, '/?lang=de', 'public language switcher includes detected locale');
        [$s, $h, $b] = $anon->get('/category/developpement-web?lang=fr');
        contains($b, '/category/developpement-web?lang=de', 'public language switcher preserves current path');
        contains($b, '/category/developpement-web?lang=en', 'public language switcher includes all detected locales');
        [$s, $h, $b] = $admin->get('/admin/translations?lang=fr');
        eq($s, 200, 'admin translations page 200 with new locale');
        contains($b, '/admin/translations?lang=de', 'admin translations language switcher includes detected locale');
        contains($b, 'Deutsch', 'admin translations switcher uses detected label');
        [$s, $h, $b] = $admin->get('/admin?lang=en');
        contains($b, '/admin?lang=de', 'admin layout language switcher preserves admin path and includes new locale');
        [$s, $h, $b] = $admin->post('/admin/translations?lang=de', [
            '_csrf' => $csrf, 'locale' => 'de', 'strings' => ['site_title' => 'Blog DE Aktualisiert'],
        ]);
        eq($s, 303, 'saving new detected locale redirects');
        [$s, $h, $b] = $anon->get('/?lang=de');
        contains($b, 'Blog DE Aktualisiert', 'edited new locale translation served');
        $loadedDe = include $deFile;
        eq($loadedDe['site_title'] ?? '', 'Blog DE Aktualisiert', 'new locale language file updated');
    } finally {
        @unlink($deFile);
    }
    $anon2 = new Client($primary['base'], $state['tmp'], 'dynlang2');
    [$s, $h, $b] = $anon2->get('/?lang=de');
    eq($s, 200, 'removed locale falls back safely');
    contains($b, 'Derniers articles', 'removed locale falls back to default French');
    notContains($b, '?lang=de', 'removed language file disappears from switcher');
});

test('database settings switch to MariaDB evidence, recovery and secret handling', static function () use ($state, $primary, $pdo): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $anon = new Client($primary['base'], $state['tmp'], 'dberr');
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test', 'captcha_site_key' => '',
        'captcha_secret' => '', 'db_driver' => 'mariadb', 'db_host' => '127.0.0.1', 'db_port' => '1',
        'db_database' => 'blog', 'db_user' => 'blog', 'db_password' => 'db-secret-pw',
    ]);
    eq($s, 303, 'save MariaDB settings redirects');
    $cfg = (new DataFile($state['tmp'] . '/storage/database.php', 0600, 0700))->read();
    eq($cfg['driver'] ?? '', 'mariadb', 'database config file switched to mariadb');
    eq($cfg['password'] ?? '', 'db-secret-pw', 'db password stored in config file');
    eq(fileperms($state['tmp'] . '/storage/database.php') & 0777, 0600, 'db config file 0600');
    [$s, $h, $b] = $anon->get('/?lang=fr');
    eq($s, 500, 'unreachable MariaDB yields 500 friendly error');
    contains($b, 'database.php', 'MariaDB error names database config file');
    contains($b, 'MariaDB', 'error identifies MariaDB driver selection');
    notContains($b, 'Stack trace', 'production-style error has no stack trace');
    notContains($b, '#0 ', 'error has no trace frames');
    notContains($b, 'db-secret-pw', 'db password never echoed in error');
    [$s, $h, $b] = $admin->get('/admin/settings?lang=fr');
    eq($s, 500, 'admin unavailable while MariaDB unreachable');
    notContains($b, 'db-secret-pw', 'db password not echoed in admin error');
    // revert by editing the config file back to SQLite
    (new DataFile($state['tmp'] . '/storage/database.php', 0600, 0700))->write([
        'driver' => 'sqlite',
        'sqlite_path' => $state['dbPath'],
    ]);
    [$s, $h, $b] = $anon->get('/?lang=fr');
    eq($s, 200, 'reverting config file to SQLite restores site');
    contains($b, 'Derniers articles', 'site works after SQLite restore');
});

test('date style formatter handles locale patterns', static function (): void {
    eq(\BlogCms\DateFormatter::format('2026-12-25 14:30:05', 'HH-mm-ss le JJ-MM-YYYY', 'fr'), '14-30-05 le 25-12-2026', 'French date_style tokens');
    eq(\BlogCms\DateFormatter::format('2026-01-05 09:04:03', 'MM/DD/YYYY HH:mm', 'en'), '01/05/2026 09:04', 'English date_style tokens');
    eq(\BlogCms\DateFormatter::format('', 'HH:mm', 'en'), '', 'empty datetime formats to empty');
});

test('static pages, articles in menu, date_style, search and pagination', static function () use ($primary, $state, $pdo): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $anon = new Client($primary['base'], $state['tmp'], 'features');

    // AJAX slug autocomplete endpoint (used on new forms' title blur)
    [$s, $h, $b] = $admin->get('/admin/slug?type=article&title=' . rawurlencode('Mon Article Été'));
    eq($s, 200, 'slug autocomplete article 200');
    contains(strtolower($h), 'application/json', 'slug autocomplete returns JSON');
    eq(json_decode($b, true)['slug'] ?? '', 'mon-article-ete', 'slug autocomplete normalises title');
    [$s, $h, $b] = $admin->get('/admin/slug?type=page&title=Page+Test');
    eq(json_decode($b, true)['slug'] ?? '', 'page-test', 'slug autocomplete for pages');
    [$s, $h, $b] = $admin->get('/admin/slug?type=category&title=' . rawurlencode('Été à Paris'));
    eq(json_decode($b, true)['slug'] ?? '', 'ete-a-paris', 'slug autocomplete for categories');
    [$s, $h, $b] = $admin->get('/admin/slug?type=article&title=');
    eq($s, 200, 'slug autocomplete empty title 200');
    eq(json_decode($b, true)['slug'] ?? 'x', '', 'slug autocomplete empty title returns empty slug');
    [$s, $h, $b] = $admin->get('/admin/slug?type=bogus&title=Hello');
    eq($s, 400, 'slug autocomplete rejects invalid type');
    $guestSlug = new Client($primary['base'], $state['tmp'], 'guestslug');
    [$s, $h, $b] = $guestSlug->get('/admin/slug?type=article&title=Hello');
    eq($s, 303, 'slug autocomplete requires admin login');
    [$s, $h, $b] = $admin->get('/admin/categories/new?lang=fr');
    contains($b, 'data-slug-autocomplete="/admin/slug?type=category&amp;lang=fr"', 'new category form wires slug autocomplete');
    [$s, $h, $b] = $admin->get('/admin/articles/new?lang=fr');
    contains($b, 'data-slug-autocomplete="/admin/slug?type=article&amp;lang=fr"', 'new article form wires slug autocomplete');
    [$s, $h, $b] = $admin->get('/admin/pages/new?lang=fr');
    contains($b, 'data-slug-autocomplete="/admin/slug?type=page&amp;lang=fr"', 'new page form wires slug autocomplete');

    // Static page CRUD, no datetime, sanitised, main-menu link.
    [$s, $h, $b] = $admin->get('/admin/pages/new?lang=fr');
    eq($s, 200, 'admin page form loads');
    contains($b, 'trix-editor', 'page form uses Trix');
    [$s, $h, $b] = $admin->post('/admin/pages', [
        '_csrf' => $csrf, 'title' => 'Contact Test', 'slug' => 'contact-test',
        'body' => '<p>Hello <script>alert(1)</script></p>', 'in_menu' => '1',
    ]);
    eq($s, 303, 'page create redirects');
    [$s, $h, $b] = $anon->get('/page/contact-test?lang=fr');
    eq($s, 200, 'public static page 200');
    contains($b, 'Contact Test', 'page title rendered');
    contains($b, 'Hello', 'page body rendered');
    notContains($b, '<script>alert(1)</script>', 'page rich text sanitised');
    contains($b, 'href="/page/contact-test?lang=fr"', 'static page linked in main menu');
    notContains($b, 'published_at', 'static page has no datetime field');
    [$s, $h, $b] = $anon->get('/page/missing-page?lang=fr');
    eq($s, 404, 'missing page 404');

    // Article with published datetime + in_menu checkbox
    [$s, $h, $b] = $admin->get('/admin/articles/new?lang=fr');
    contains($b, 'id="published_at"', 'article form has publish datetime');
    contains($b, 'name="in_menu"', 'article form has main-menu option');
    [$s, $h, $b] = $admin->post('/admin/articles', [
        '_csrf' => $csrf, 'title' => 'Date Styled Article', 'slug' => 'date-styled-article',
        'category_id' => '1', 'body' => '<p>Date body</p>', 'in_menu' => '1', 'published_at' => '2026-12-25T14:30:05',
    ]);
    eq($s, 303, 'article create with date/menu redirects');
    $articleId = (int) $pdo->query("SELECT id FROM articles WHERE slug = 'date-styled-article'")->fetchColumn();
    ok($articleId > 0, 'date styled article row created');
    [$s, $h, $b] = $anon->get('/article/date-styled-article?lang=fr');
    eq($s, 200, 'article with datetime renders');
    contains($b, '14-30-05 le 25-12-2026', 'article datetime formatted with fr date_style');
    contains($b, 'href="/article/date-styled-article?lang=fr"', 'article in main menu');
    [$s, $h, $b] = $anon->get('/article/date-styled-article?lang=en');
    contains($b, '14:30:05 on 12/25/2026', 'article datetime formatted with en date_style');

    // Front-side search and pagination with items_per_page setting.
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test', 'captcha_site_key' => '',
        'captcha_secret' => '', 'db_driver' => 'sqlite', 'items_per_page' => '1',
    ]);
    eq($s, 303, 'save items_per_page=1 redirects');
    [$s, $h, $b] = $anon->get('/?lang=fr');
    contains($b, '/?lang=fr&amp;page=2', 'home pagination link for second page');
    contains($b, '<menu class="buttons">', 'oat pagination component rendered');
    [$s, $h, $b] = $anon->get('/?lang=fr&page=2');
    eq($s, 200, 'home page 2 renders');
    [$s, $h, $b] = $anon->get('/search?lang=fr&q=Date+Styled');
    eq($s, 200, 'public search renders');
    contains($b, 'Date Styled Article', 'public search finds article');
    [$s, $h, $b] = $anon->get('/search?lang=fr&q=Contact');
    contains($b, 'Contact Test', 'public search finds page');
    [$s, $h, $b] = $admin->get('/admin/articles?lang=fr&q=Date');
    eq($s, 200, 'admin article search renders');
    contains($b, 'Date Styled Article', 'admin article search finds article');
    [$s, $h, $b] = $admin->get('/admin/categories?lang=fr&q=Tech');
    contains($b, 'Technologie', 'admin category search finds category');
    [$s, $h, $b] = $admin->get('/admin/pages?lang=fr&q=Contact');
    contains($b, 'Contact Test', 'admin page search finds page');
    [$s, $h, $b] = $admin->get('/admin/pages?lang=fr');
    contains($b, '<menu class="buttons">', 'admin list has pagination');
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test', 'captcha_site_key' => '',
        'captcha_secret' => '', 'db_driver' => 'sqlite', 'items_per_page' => '6',
    ]);
    eq($s, 303, 'restore items_per_page=6 redirects');
});

test('downloads publish with upload, search, sitemap and protected storage', static function () use ($root, $primary, $state, $pdo): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $anon = new Client($primary['base'], $state['tmp'], 'downloads');
    $file = $state['tmp'] . '/sample-download.txt';
    file_put_contents($file, "hello download\n");

    [$s, $h, $b] = $admin->postMultipart('/admin/downloads?lang=fr', [
        '_csrf' => $csrf, 'title' => 'Guide PDF', 'description' => 'A public download',
    ], ['file' => $file]);
    eq($s, 303, 'download create upload redirects');
    $row = $pdo->query("SELECT * FROM downloads WHERE title = 'Guide PDF'")->fetch();
    ok(is_array($row) && (int) ($row['id'] ?? 0) > 0, 'download row inserted');
    $downloadId = (int) $row['id'];
    $stored = $state['tmp'] . '/storage/downloads/' . $row['filename'];
    ok(is_file($stored), 'download stored outside public root');
    eq(fileperms($stored) & 0777, 0640, 'stored download permissions 0640');

    [$s, $h, $b] = $anon->get('/downloads?lang=fr');
    eq($s, 200, 'public downloads page 200');
    contains($b, 'Guide PDF', 'download listed publicly');
    contains($b, '/downloads/' . $downloadId . '/file', 'download link present');
    [$s, $h, $b] = $anon->get('/downloads/' . $downloadId . '/file');
    eq($s, 200, 'download stream 200');
    eq($b, "hello download\n", 'download stream body matches upload');
    contains($h, 'Content-Disposition: attachment', 'download served as attachment');
    contains(strtolower($h), 'content-type: text/plain', 'download mime detected');

    [$s, $h, $b] = $admin->get('/admin/downloads?lang=fr&q=Guide');
    contains($b, 'Guide PDF', 'admin download search finds item');
    [$s, $h, $b] = $admin->post('/admin/downloads/' . $downloadId . '?lang=fr', [
        '_csrf' => $csrf, 'title' => 'Guide PDF Updated', 'description' => 'Updated',
    ]);
    eq($s, 303, 'download metadata update redirects');
    [$s, $h, $b] = $anon->get('/downloads?lang=fr');
    contains($b, 'Guide PDF Updated', 'updated download title visible');
    [$s, $h, $b] = $anon->get('/sitemap?lang=fr');
    eq($s, 200, 'dynamic sitemap page 200');
    contains($b, 'Plan du site', 'sitemap heading rendered');
    contains($b, '/article/date-styled-article?lang=fr', 'sitemap lists articles');
    contains($b, '/page/contact-test?lang=fr', 'sitemap lists pages');
    [$s, $h, $b] = $anon->get('/sitemap.xml');
    eq($s, 200, 'sitemap.xml 200');
    contains($h, 'application/xml', 'sitemap.xml content type');
    contains($b, '<urlset', 'sitemap.xml urlset present');

    [$s, $h, $b] = $admin->post('/admin/downloads/' . $downloadId . '/delete?lang=fr', ['_csrf' => $csrf]);
    eq($s, 303, 'download delete redirects');
    clearstatcache(true, $stored);
    ok(!is_file($stored), 'download file removed on delete — ' . $stored);
    eq((int) $pdo->query('SELECT COUNT(*) FROM downloads WHERE id = ' . $downloadId)->fetchColumn(), 0, 'download row removed');
});

test('settings header/footer/logo/menu toggles and login CAPTCHA', static function () use ($primary, $state): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    $anon = new Client($primary['base'], $state['tmp'], 'settings2');
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $logoFile = $state['tmp'] . '/logo.png';
    file_put_contents($logoFile, $png);

    [$s, $h, $b] = $admin->get('/admin/settings?lang=fr');
    eq($s, 200, 'settings page loads');
    contains($b, '<nav class="admin-tabs"', 'admin menu rendered as tabs');
    contains($b, 'role="tablist"', 'oat tablist used for admin menu');
    contains($b, 'id="language-select"', 'admin language selector is a dropdown');
    contains($b, 'id="password"', 'password fieldset present inside settings');
    notContains($b, 'href="/admin/password', 'password is not a separate admin menu item');
    [$s, $h, $b] = $admin->postMultipart('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'sepia', 'captcha_provider' => 'test', 'captcha_site_key' => '',
        'captcha_secret' => '', 'db_driver' => 'sqlite', 'items_per_page' => '6',
        'header_html' => '<p>Custom Header</p><script>x()</script>',
        'footer_html' => '<p>Custom Footer</p>',
        'sitemap_in_menu' => '0', 'downloads_in_menu' => '0', 'login_captcha_enabled' => '1',
    ], ['logo' => $logoFile]);
    eq($s, 303, 'settings with uploads and toggles redirects');
    [$s, $h, $b] = $anon->get('/?lang=fr');
    contains($b, 'Custom Header', 'editable header rendered');
    contains($b, 'Custom Footer', 'editable footer rendered');
    notContains($b, '<script>x()</script>', 'editable header sanitised');
    contains($b, '/site/logo', 'uploaded logo referenced');
    notContains($b, '/sitemap?lang=fr', 'sitemap menu item hidden when disabled');
    notContains($b, '/downloads?lang=fr', 'downloads menu item hidden when disabled');
    contains($b, 'href="/admin/login?lang=fr"', 'footer admin link present');
    contains($b, 'href="/admin/login?lang=fr" mu-disabled', 'footer admin link uses full navigation');
    contains($b, 'data-theme="sepia"', 'saved theme applied');
    [$s, $h, $b] = $anon->get('/site/logo');
    eq($s, 200, 'uploaded logo served');
    contains($h, 'Content-Type: image/png', 'logo content type png');
    ok($b === $png, 'logo bytes match uploaded image');

    // hCaptcha/test CAPTCHA enabled on admin login page
    $login = new Client($primary['base'], $state['tmp'], 'logincaptcha');
    [$s, $h, $b] = $login->get('/admin/login?lang=fr');
    eq($s, 200, 'login page loads with captcha enabled');
    contains($b, 'href="/?lang=fr"', 'admin login page links back to public site');
    contains($b, 'id="language-select"', 'admin login page has dynamic language dropdown');
    contains($b, 'name="h-captcha-response"', 'login CAPTCHA field rendered when enabled');
    $loginCsrf = csrfFrom($b);
    [$s, $h, $b] = $login->post('/admin/login?lang=fr', [
        '_csrf' => $loginCsrf, 'username' => 'admin', 'password' => 'admin123',
    ]);
    eq($s, 422, 'login rejected without CAPTCHA token when enabled');
    [$s, $h, $b] = $login->post('/admin/login?lang=fr', [
        '_csrf' => $loginCsrf, 'username' => 'admin', 'password' => 'admin123', 'h-captcha-response' => 'test-pass',
    ]);
    eq($s, 303, 'login succeeds with valid CAPTCHA token');

    // Restore defaults and remove logo
    [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
        '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test', 'captcha_site_key' => '',
        'captcha_secret' => '', 'db_driver' => 'sqlite', 'items_per_page' => '6',
        'header_html' => '', 'footer_html' => '', 'sitemap_in_menu' => '1', 'downloads_in_menu' => '1',
        'login_captcha_enabled' => '0', 'remove_logo' => '1',
    ]);
    eq($s, 303, 'restore settings redirects');
    [$s, $h, $b] = $anon->get('/?lang=fr');
    contains($b, '/sitemap?lang=fr', 'sitemap menu item shown when enabled');
    contains($b, '/downloads?lang=fr', 'downloads menu item shown when enabled');
    [$s, $h, $b] = $login->get('/admin/login?lang=fr');
    notContains($b, 'name="h-captcha-response"', 'login CAPTCHA field hidden when disabled');
});

test('password change requires current password and works', static function () use ($primary, $state, $pdo): void {
    /** @var Client $admin */
    $admin = $GLOBALS['adminClient'];
    /** @var string $csrf */
    $csrf = $GLOBALS['csrf'];
    [$s, $h, $b] = $admin->post('/admin/password?lang=fr', [
        '_csrf' => $csrf, 'current_password' => 'wrong', 'new_password' => 'newpass123', 'confirm_password' => 'newpass123',
    ]);
    eq($s, 422, 'password change with wrong current password rejected');
    [$s, $h, $b] = $admin->post('/admin/password?lang=fr', [
        '_csrf' => $csrf, 'current_password' => 'admin123', 'new_password' => 'newpass123', 'confirm_password' => 'newpass124',
    ]);
    eq($s, 422, 'password confirmation mismatch rejected');
    [$s, $h, $b] = $admin->post('/admin/password?lang=fr', [
        '_csrf' => $csrf, 'current_password' => 'admin123', 'new_password' => 'newpass123', 'confirm_password' => 'newpass123',
    ]);
    eq($s, 303, 'valid password change redirects');
    [$s, $h, $b] = $admin->post('/admin/logout?lang=fr', ['_csrf' => $csrf]);
    eq($s, 303, 'logout redirects');
    contains($h, 'Location: /?lang=fr', 'logout returns to public index');
    $cOld = new Client($primary['base'], $state['tmp'], 'oldpass');
    [$s, $h, $b] = loginClient($cOld, 'admin', 'admin123');
    eq($s, 401, 'old password rejected after change');
    $cNew = new Client($primary['base'], $state['tmp'], 'newpass');
    [$s, $h, $b] = loginClient($cNew, 'admin', 'newpass123');
    eq($s, 303, 'new password accepted');
    // restore seed password
    [$s, $h, $b] = $cNew->get('/admin/password?lang=fr');
    $csrf2 = csrfFrom($b);
    $cNew->post('/admin/password?lang=fr', [
        '_csrf' => $csrf2, 'current_password' => 'newpass123', 'new_password' => 'admin123', 'confirm_password' => 'admin123',
    ]);
    // sessions table has rows (DB-backed sessions)
    ok((int) $pdo->query('SELECT COUNT(*) FROM sessions')->fetchColumn() >= 1, 'database-backed session row exists');
});

// ---------------------------------------------------------------------------
// Worker mode, production mode, expiry and lockout servers
// ---------------------------------------------------------------------------

test('worker-mode entry handles two independent requests', static function () use ($root, $state): void {
    $stub = $state['tmp'] . '/worker-stub.php';
    $outFile = $state['tmp'] . '/worker-out.txt';
    file_put_contents($stub, '<?php
function frankenphp_handle_request($handler) {
    static $n = 0;
    $n++;
    if ($n === 1) {
        $_SERVER["REQUEST_METHOD"] = "GET";
        $_SERVER["REQUEST_URI"] = "/?lang=en";
        $_SERVER["QUERY_STRING"] = "lang=en";
        $_GET = ["lang" => "en"];
    } else {
        $_SERVER["REQUEST_METHOD"] = "GET";
        $_SERVER["REQUEST_URI"] = "/";
        $_SERVER["QUERY_STRING"] = "";
        $_GET = [];
    }
    ob_start();
    $handler();
    $html = ob_get_clean();
    file_put_contents(' . var_export($outFile, true) . ', "===RESPONSE " . $n . "===\\n" . $html, FILE_APPEND);
    return $n < 2;
}
');
    $env = array_merge(getenv(), [
        'APP_ENV' => 'test',
        'CWF_DB_CONFIG' => $state['tmp'] . '/storage/database.php',
        'CWF_SECRETS_FILE' => $state['tmp'] . '/storage/secrets.php',
        'CWF_STORAGE_DIR' => $state['tmp'] . '/storage',
        'CWF_LANG_DIR' => $state['tmp'] . '/lang',
        'CWF_HCAPTCHA_TIMEOUT' => '1',
    ]);
    @unlink($outFile);
    $proc = proc_open(
        [PHP_BINARY, '-d', 'auto_prepend_file=' . $stub, $root . '/index.php'],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $root,
        $env
    );
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $rc = proc_close($proc);
    eq($rc, 0, 'worker stub exits 0 (' . trim((string) $out . (string) $err) . ')');
    $captured = (string) @file_get_contents($outFile);
    $parts = explode('===RESPONSE ', $captured);
    ok(count($parts) >= 3, 'worker loop processed two requests');
    contains($parts[1] ?? '', 'Latest articles', 'first worker request rendered English');
    contains($parts[2] ?? '', 'Derniers articles', 'second worker request rendered French without leaked locale');
    notContains($parts[2] ?? '', 'Latest articles', 'second worker request unaffected by first');
});

test('production mode error handling and config-file recovery', static function () use ($root, $state): void {
    $tmp = $state['tmp'] . '-prod';
    mkdir($tmp, 0700, true);
    $prod = startServer($root, $tmp, [
        'APP_ENV' => 'production',
    ], 'prod-missing');
    $c = new Client($prod['base'], $tmp, 'prod');
    [$s, $h, $b] = $c->get('/?lang=fr');
    eq($s, 500, 'missing DB in production mode returns 500');
    contains($b, 'storage/database.php', 'production missing DB names fixed config file');
    contains($b, 'schema.sql', 'production missing DB names recovery path');
    notContains($b, 'Stack trace', 'production missing DB has no stack trace');
    notContains($b, '#0 ', 'production missing DB has no trace frames');
    contains($b, 'Blog CMS', 'friendly error page rendered in shell');
    rmTree($tmp);
});

test('production rejects test CAPTCHA provider', static function () use ($root): void {
    $tmp = sys_get_temp_dir() . '/blogcms-test-prod2-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmp, 0700, true);
    mkdir($tmp . '/storage', 0700, true);
    mkdir($tmp . '/lang', 0755, true);
    foreach (glob($root . '/lang/*.php') ?: [] as $f) {
        copy($f, $tmp . '/lang/' . basename($f));
    }
    $dbPath = $tmp . '/storage/database.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo->exec((string) file_get_contents($root . '/config/init.sql'));
    chmod($dbPath, 0600);
    // Production uses fixed root-relative storage; stage a temporary fixed config
    // pointing at the test DB and restore any previous file afterwards.
    $rootStorage = $root . '/storage';
    if (!is_dir($rootStorage)) {
        mkdir($rootStorage, 0700, true);
    }
    $fixedConfig = $rootStorage . '/database.php';
    $backup = is_file($fixedConfig) ? (string) file_get_contents($fixedConfig) : null;
    $backupPerms = is_file($fixedConfig) ? (fileperms($fixedConfig) & 0777) : null;
    $backupSecrets = is_file($rootStorage . '/secrets.php') ? (string) file_get_contents($rootStorage . '/secrets.php') : null;
    try {
        (new DataFile($fixedConfig, 0600, 0700))->write(['driver' => 'sqlite', 'sqlite_path' => $dbPath]);
        $prod = startServer($root, $tmp, ['APP_ENV' => 'production'], 'prod-provider');
        $admin = new Client($prod['base'], $tmp, 'admin');
        [$s, $h, $b] = loginClient($admin);
        eq($s, 303, 'production admin login works');
        [$s, $h, $b] = $admin->get('/admin/settings?lang=fr');
        $csrf = csrfFrom($b);
        [$s, $h, $b] = $admin->post('/admin/settings?lang=fr', [
            '_csrf' => $csrf, 'theme' => 'default', 'captcha_provider' => 'test', 'captcha_site_key' => '',
            'captcha_secret' => '', 'db_driver' => 'sqlite',
        ]);
        eq($s, 303, 'production settings save redirects');
        $pdo2 = dbPdo($dbPath);
        eq((string) $pdo2->query("SELECT value FROM settings WHERE key = 'captcha_provider'")->fetchColumn(), '', 'production forces test CAPTCHA provider to empty');
        $anon = new Client($prod['base'], $tmp, 'anon');
        [$s, $h, $b] = $anon->post('/article/bienvenue-blog-cms/comment?lang=fr', [
            'author_name' => 'Alice', 'author_email' => '', 'body' => 'Hi', 'h-captcha-response' => 'test-pass',
        ]);
        eq($s, 422, 'production rejects test viewer token when CAPTCHA unconfigured');
        eq((int) $pdo2->query('SELECT COUNT(*) FROM comments')->fetchColumn(), 0, 'production test token created no comment');
    } finally {
        if ($backup !== null) {
            file_put_contents($fixedConfig, $backup);
            @chmod($fixedConfig, (int) $backupPerms);
        } else {
            @unlink($fixedConfig);
        }
        if ($backupSecrets !== null) {
            file_put_contents($rootStorage . '/secrets.php', $backupSecrets);
        }
    }
    rmTree($tmp);
});

test('session expiry and login lockout with test overrides', static function () use ($root, $state): void {
    // Idle expiry server
    $tmpIdle = sys_get_temp_dir() . '/blogcms-idle-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmpIdle, 0700, true);
    mkdir($tmpIdle . '/storage', 0700, true);
    mkdir($tmpIdle . '/lang', 0755, true);
    foreach (glob($root . '/lang/*.php') ?: [] as $f) {
        copy($f, $tmpIdle . '/lang/' . basename($f));
    }
    $dbPath = $tmpIdle . '/storage/database.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo->exec((string) file_get_contents($root . '/config/init.sql'));
    chmod($dbPath, 0600);
    (new DataFile($tmpIdle . '/storage/database.php', 0600, 0700))->write(['driver' => 'sqlite', 'sqlite_path' => $dbPath]);
    $idle = startServer($root, $tmpIdle, ['CWF_SESSION_IDLE_SECONDS' => '1', 'CWF_SESSION_ABSOLUTE_SECONDS' => '100'], 'idle');
    $c = new Client($idle['base'], $tmpIdle, 'idle');
    [$s, $h, $b] = loginClient($c);
    eq($s, 303, 'idle server login works');
    sleep(2);
    [$s, $h, $b] = $c->get('/admin?lang=fr');
    eq($s, 303, 'idle-expired session redirects to login');
    contains($h, 'Location: /admin/login', 'idle expiry redirect target');
    // Lockout + unlock server
    $tmpLock = sys_get_temp_dir() . '/blogcms-lock-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($tmpLock, 0700, true);
    mkdir($tmpLock . '/storage', 0700, true);
    mkdir($tmpLock . '/lang', 0755, true);
    foreach (glob($root . '/lang/*.php') ?: [] as $f) {
        copy($f, $tmpLock . '/lang/' . basename($f));
    }
    $dbPath2 = $tmpLock . '/storage/database.sqlite';
    $pdo2 = new PDO('sqlite:' . $dbPath2);
    $pdo2->exec((string) file_get_contents($root . '/config/schema.sql'));
    $pdo2->exec((string) file_get_contents($root . '/config/init.sql'));
    chmod($dbPath2, 0600);
    (new DataFile($tmpLock . '/storage/database.php', 0600, 0700))->write(['driver' => 'sqlite', 'sqlite_path' => $dbPath2]);
    $lock = startServer($root, $tmpLock, [
        'CWF_LOGIN_MAX_ATTEMPTS' => '5', 'CWF_LOGIN_WINDOW_SECONDS' => '900', 'CWF_LOGIN_LOCK_SECONDS' => '2',
        'CWF_SESSION_IDLE_SECONDS' => '100', 'CWF_SESSION_ABSOLUTE_SECONDS' => '100',
    ], 'lock');
    $lc = new Client($lock['base'], $tmpLock, 'lock');
    [$s, $h, $b] = $lc->get('/admin/login');
    $csrf = csrfFrom($b);
    for ($i = 0; $i < 5; $i++) {
        [$s, $h, $b] = $lc->post('/admin/login?lang=fr', ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'wrong']);
        eq($s, 401, 'failed login attempt ' . ($i + 1) . ' returns 401');
    }
    [$s, $h, $b] = $lc->post('/admin/login?lang=fr', ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'admin123']);
    eq($s, 429, 'correct password during lockout returns 429');
    sleep(3);
    [$s, $h, $b] = $lc->get('/admin/login');
    $csrf = csrfFrom($b);
    [$s, $h, $b] = $lc->post('/admin/login?lang=fr', ['_csrf' => $csrf, 'username' => 'admin', 'password' => 'admin123']);
    eq($s, 303, 'login succeeds after lockout expires');
    rmTree($tmpIdle);
    rmTree($tmpLock);
    rmTree($state['tmp'] . '-prod');
});

test('static packaging, schema portability and docs checks', static function () use ($root): void {
    $dockerfile = (string) file_get_contents($root . '/Dockerfile');
    contains($dockerfile, 'FROM dunglas/frankenphp', 'Dockerfile uses dunglas/frankenphp');
    contains(strtolower($dockerfile), 'alpine', 'Dockerfile uses Alpine image');
    contains($dockerfile, 'pdo_sqlite', 'Dockerfile installs pdo_sqlite');
    contains($dockerfile, 'pdo_mysql', 'Dockerfile installs pdo_mysql');
    contains($dockerfile, 'apcu', 'Dockerfile installs apcu');
    $compose = (string) file_get_contents($root . '/docker-compose.yml');
    contains($compose, 'build: .', 'docker-compose builds image');
    contains($compose, '8080', 'docker-compose exposes 8080');
    $caddy = (string) file_get_contents($root . '/Caddyfile');
    contains($caddy, 'root * /app/public', 'Caddyfile roots at public');
    contains($caddy, 'php_server', 'Caddyfile enables php_server');
    contains($caddy, 'file /app/index.php', 'Caddyfile sets worker script /app/index.php');
    contains($caddy, 'match *', 'Caddyfile forwards non-static requests to worker');
    $mariadbSchema = (string) file_get_contents($root . '/config/schema.mariadb.sql');
    ok(stripos($mariadbSchema, 'AUTOINCREMENT') === false, 'MariaDB schema has no SQLite AUTOINCREMENT');
    ok(stripos($mariadbSchema, 'PRAGMA') === false, 'MariaDB schema has no SQLite PRAGMA');
    contains($mariadbSchema, 'AUTO_INCREMENT', 'MariaDB schema uses AUTO_INCREMENT');
    $sqliteSchema = (string) file_get_contents($root . '/config/schema.sql');
    foreach (['users', 'settings', 'categories', 'category_closure', 'articles', 'pages', 'downloads', 'comments', 'login_attempts', 'sessions'] as $table) {
        contains($sqliteSchema, 'CREATE TABLE ' . $table, "SQLite schema has table $table");
    }
    $readme = (string) file_get_contents($root . '/README.md');
    contains($readme, 'schema.mariadb.sql', 'README documents MariaDB init');
    contains($readme, 'init.sql', 'README documents SQLite init');
    contains($readme, 'php tests/run.php', 'README documents test command');
    contains($readme, 'php -d apc.enable_cli=1 -S', 'README documents local server command');
    contains($readme, 'docker compose up', 'README documents Docker command');
    $muSetup = (string) file_get_contents($root . '/public/assets/mu-setup.js');
    contains($muSetup, 'mu.init(', 'mu-setup initialises Mujs.js');
    notContains($muSetup, 'errorFallback: false', 'error fallback is not disabled');
});

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------

echo "\nPassed: {$GLOBALS['pass']}, Failed: {$GLOBALS['fail']}\n";
if ($GLOBALS['fail'] > 0) {
    echo "Failures:\n";
    foreach ($GLOBALS['failures'] as $f) {
        echo " - $f\n";
    }
    exit(1);
}
exit(0);
