<?php

namespace App\Services\Studio;

use App\Models\Service;
use App\Services\Provisioning\WhmClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/** Panel-only, versioned Studio publisher. No provider credentials or customer files in API results. */
class StudioPublisher
{
    private const BUNDLE = '076ed0559eb4a4d2d09cc890d6198f034ccbcb59b1bd6b0b264c3ba0cef1823e';
    private const LAUNCHER = '059399c0b9dec4ebb0f0884c48978618f7e00bee4a3a505898b84fc28de7bf46';
    private const INDEXES = ['index.php', 'index.html', 'index.htm'];
    private WhmClient $client;
    private Service $service;
    private string $home;
    private int $uid;

    protected function artifacts(): array
    {
        $base = dirname(base_path()).'/studio-stage.sOsXeb/servernet/releases/';
        $zip = $base.self::BUNDLE.'.zip';
        $php = $base.self::LAUNCHER.'.php.txt';
        abort_unless(is_file($zip) && is_file($php), 503);
        $bytes = file_get_contents($zip);
        $launcher = file_get_contents($php);
        abort_unless(hash('sha256', $bytes) === self::BUNDLE && hash('sha256', $launcher) === self::LAUNCHER, 503);
        return [$bytes, $launcher];
    }

    protected function healthy(string $domain, string $path, string $id): bool
    {
        // Only a primary domain reverified by WHM. Pin one public A record, no proxy, redirect or auth.
        $ip = gethostbyname($domain);
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }
        $curl = curl_init('https://'.$domain.'/'.$path.'?sncheck='.bin2hex(random_bytes(10)));
        $marker = false;
        $size = 0;
        curl_setopt_array($curl, [
            CURLOPT_RESOLVE => [$domain.':443:'.$ip], CURLOPT_PROXY => '', CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => ['Cache-Control: no-cache'],
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$marker, $id) {
                if (strtolower(trim($line)) === 'x-servernet-site: '.$id) {
                    $marker = true;
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$size) {
                $size += strlen($chunk);
                return $size <= 262144 ? strlen($chunk) : 0;
            },
        ]);
        return curl_exec($curl) === true && curl_getinfo($curl, CURLINFO_RESPONSE_CODE) === 200 && $size > 0 && $marker;
    }

    private function call(string $function, array $params): array
    {
        $result = $this->client->uapiAs($this->service->username, 'Fileman', $function, $params);
        abort_unless($result['ok'] ?? false, 502);
        return $result['data'];
    }

    private function location(): void
    {
        $s = $this->service;
        app(StudioHosting::class)->current($s);
        abort_unless($this->client->accountState($s->username, $s->domain) === true, 409);
        $info = $this->call('get_file_information', ['path' => 'public_html']);
        abort_unless(($info['type'] ?? '') === 'dir' && (int) ($info['uid'] ?? 0) > 0
            && preg_match('~\A/home[0-9]*/'.preg_quote($s->username, '~').'/public_html\z~', $info['fullpath'] ?? ''), 422);
        $this->home = dirname($info['fullpath']);
        $this->uid = (int) $info['uid'];
    }

    private function digest(string $path, ?array $info = null): string
    {
        // cPanel does not return metadata for private dotfiles unless explicitly requested.
        $info ??= $this->call('get_file_information', ['path' => $path, 'show_hidden' => 1]);
        $expected = $this->home.'/'.$path;
        abort_unless(($info['type'] ?? '') === 'file' && (int) ($info['uid'] ?? -1) === $this->uid
            && ($info['fullpath'] ?? '') === $expected && (int) ($info['size'] ?? 999999) <= 262144, 409);
        $r = $this->call('get_file_content', [
            'dir' => dirname($path), 'file' => basename($path), 'update_html_document_encoding' => 0,
        ]);
        abort_unless(($r['path'] ?? '') === $expected && is_string($r['content'] ?? null)
            && strlen($r['content']) === (int) $info['size'], 409);
        return hash('sha256', $r['content']);
    }

    private function snapshot(): array
    {
        $this->location();
        $files = [];
        $entries = $this->call('list_files', ['dir' => 'public_html', 'show_hidden' => 1]);
        abort_unless(array_is_list($entries), 502);
        foreach ($entries as $item) {
            $name = $item['file'] ?? '';
            // Refuse to replace an installed CMS or an unrecognised index/alias.
            abort_if(! is_string($name) || $name === '' || in_array(strtolower($name), ['wp-config.php','wp-admin','artisan'], true), 409);
            if (preg_match('/\A(?:index|default)\.[^.]+\z/i', $name)) {
                abort_unless(in_array($name, self::INDEXES, true), 409);
                $files[$name] = $this->digest('public_html/'.$name, $item);
            }
        }
        ksort($files);
        return $files;
    }

    private function move(string $source, string $destination): void
    {
        $this->call('move_file', compact('source', 'destination'));
    }

    private function write(string $path, string $content): void
    {
        $this->call('save_file_content', ['dir' => dirname($path), 'file' => basename($path), 'content' => $content,
            'from_charset' => 'utf-8', 'to_charset' => 'utf-8', 'fallback' => 0]);
    }

    private function backup(string $id, string $file): string
    {
        return '.sn-'.$id.'-previous-'.$file.'.bak';
    }

    private function restore(string $id, array $before, string $current, bool $installed): void
    {
        $snapshot = $this->snapshot();
        if ($installed) {
            abort_unless($snapshot === ['index.php' => $current], 409);
        } else {
            abort_if(array_intersect_key($snapshot, $before), 409);
        }
        foreach ($before as $name => $digest) {
            abort_unless(in_array($name, self::INDEXES, true) && $this->digest($this->backup($id, $name)) === $digest, 409);
        }
        app(StudioHosting::class)->current($this->service, true);
        $moved = [];
        $park = '.sn-'.$id.'-published.bak';
        if ($installed) {
            $this->move('public_html/index.php', $park);
        }
        try {
            foreach ($before as $name => $digest) {
                $this->move($this->backup($id, $name), 'public_html/'.$name);
                $moved[$name] = $digest;
            }
        } catch (\Throwable $e) {
            foreach ($moved as $name => $digest) {
                abort_unless($this->digest('public_html/'.$name) === $digest, 409);
                $this->move('public_html/'.$name, $this->backup($id, $name));
            }
            if ($installed && $this->snapshot() === []) {
                $this->move($park, 'public_html/index.php');
            }
            throw $e;
        }
    }


    /** Project source is transferred as inert JSON. Never load, compile or run it on the panel. */
    private function project(string $template, mixed $files): string
    {
        abort_unless(is_array($files) && count($files) <= 24 && isset($files['routes/web.php']), 422);
        foreach ($files as $name => $source) {
            abort_unless(is_string($name) && strlen($name) <= 160
                && preg_match('~\A(?:routes/web\.php|(?:app|resources/views)/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+(?:\.blade)?\.php)\z~', $name)
                && is_string($source) && !str_contains($source, "\0") && strlen($source) <= 48000, 422);
        }
        // Every revision has a private Laravel tree and compiled views. Never replace the shared runtime.
        $before = <<<'PHP'
$root = $private.'/app-'.$bundle;
PHP;
        $after = <<<'PHP'
$root = $private.'/project-'.$release;
PHP;
        $insert = <<<'PHP'
            foreach ($site['project'] as $name => $body) {
                $ready(preg_match('~\A(?:routes/web\.php|(?:app|resources/views)/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+(?:\.blade)?\.php)\z~',$name));
                $dest = $tmp.'/'.$name;
                $ready(is_dir(dirname($dest)) || mkdir(dirname($dest),0700,true));
                $ready(!file_exists($dest) && file_put_contents($dest,$body) === strlen($body));
                if (!str_ends_with($name,'.blade.php')) token_get_all($body,TOKEN_PARSE);
            }
            $ready(file_put_contents($tmp.'/routes.php', '<?php require __DIR__."/routes/web.php";'));
            $db = $private.'/project.sqlite';
            $ready(!is_link($db) && (is_file($db) || touch($db)));
            $file = file_get_contents($tmp.'/site.php');
            $file = str_replace("'/messages.sqlite'", "'/project.sqlite'", $file, $databases);
            $file = str_replace("require __DIR__.'/vendor/autoload.php';",
                "\$loader = require __DIR__.'/vendor/autoload.php';\n\$loader->addPsr4('App\\\\', __DIR__.'/app');", $file, $autoload);
            $ready($databases===1 && $autoload===1 && file_put_contents($tmp.'/site.php',$file));
            $ready(rename($tmp, $root));
PHP;
        $template = str_replace($before, $after, $template, $a);
        $template = str_replace('            $ready(rename($tmp, $root));', $insert, $template, $b);
        $template = str_replace("    require \$root.'/site.php';",
            "    header('X-ServerNet-Site: '.\$release);\n    require \$root.'/site.php';", $template, $c);
        abort_unless($a === 1 && $b === 1 && $c === 1, 503);
        return $template;
    }

    private function publish(array $data, string $id, array $before): array
    {
        $s = $this->service;
        $encoded = $data['manifest'] ?? null;
        $raw = is_string($encoded) ? base64_decode($encoded, true) : false;
        $manifest = $raw ? json_decode($raw, true, 5) : null;
        abort_unless(is_array($manifest) && strlen($raw) < 120000 && is_array($manifest['labels'] ?? null)
            && preg_match('/\A[a-f0-9]{64}\z/', $manifest['owner'] ?? '')
            && in_array($manifest['lang'] ?? '', ['fa','en','tr','az','ar','ru','fr'], true)
            && is_string($manifest['page'] ?? null) && str_starts_with($manifest['page'], '<!doctype html>')
            && ! preg_match('~<\?|<(?:script|iframe|object|embed|base)\b~i', $manifest['page'])
            && ! isset($manifest['release']), 422);
        [$zip, $template] = $this->artifacts();
        if (array_key_exists('project', $manifest)) {
            $template = $this->project($template, $manifest['project']);
        }
        $partSize = 786432;
        $count = (int) ceil(strlen($zip) / $partSize);
        $instance = substr(hash('sha256', implode(':', [$s->customer_id, $s->id, $s->server_id, $s->username, $s->domain])), 0, 32);
        $entry = strtr($template, [
            'SN_RELEASE' => $id, 'SN_VERSION' => hash('sha256', $raw), 'SN_PARTS' => (string) $count,
            'SN_BUNDLE' => self::BUNDLE, 'SN_INSTANCE' => $instance,
        ]);
        $digest = hash('sha256', $entry);
        $stage = 'public_html/sn-'.$id.'.php';
        $parts = [];
        $staged = false;
        try {
            for ($i = 0; $i < $count; ++$i) {
                $file = '.sn-'.$id.'-'.$i.'.b64';
                $this->write($file, base64_encode(substr($zip, $i * $partSize, $partSize)));
                $parts[] = $file;
            }
            $privateManifest = '.sn-'.$id.'.json';
            $this->write($privateManifest, $raw);
            // Prove the private backup read path before moving any existing homepage.
            abort_unless($this->digest($privateManifest) === hash('sha256', $raw), 409);
            $this->write($stage, $entry);
            $staged = true;
            abort_unless($this->digest($stage) === $digest && $this->healthy($s->domain, basename($stage), $id), 409);
            abort_unless($this->snapshot() === $before && $this->digest($stage) === $digest, 409);
            return DB::transaction(function () use ($s, $data, $id, $stage, $before, $digest, &$staged) {
                app(StudioHosting::class)->current($s, true);
                $moved = [];
                $live = false;
                try {
                    foreach ($before as $name => $hash) {
                        $this->move('public_html/'.$name, $this->backup($id, $name));
                        $moved[$name] = $hash;
                        abort_unless($this->digest($this->backup($id, $name)) === $hash, 409);
                    }
                    $this->move($stage, 'public_html/index.php');
                    $live = true;
                    $staged = false;
                    if (! $this->healthy($s->domain, '', $id)) {
                        sleep(3); // Allow the PHP pool to revalidate the previous index.
                        abort_unless($this->healthy($s->domain, '', $id), 502);
                    }
                    abort_unless($this->snapshot() === ['index.php' => $digest], 409);
                } catch (\Throwable $e) {
                    if ($live || $moved) {
                        $this->restore($id, $moved, $digest, $live);
                    }
                    abort_unless($this->snapshot() === $before, 502);
                    return ['unchanged' => true];
                }
                $receipt = Crypt::encryptString(json_encode([$id, $data['revision'], $before, $digest], JSON_THROW_ON_ERROR));
                return ['published' => true, 'receipt' => $receipt];
            }, 1);
        } finally {
            // Only temporary paths generated for this operation. Backups and inbox always stay private.
            if ($staged) {
                try {
                    if ($this->digest($stage) === $digest) {
                        $this->call('delete_file', ['path' => $stage]);
                    }
                } catch (\Throwable) {}
            }
            foreach ($parts as $part) {
                try {
                    $this->call('delete_file', ['path' => $part]);
                } catch (\Throwable) {}
            }
        }
    }

    public function handle(Service $s, string $op, array $data): array
    {
        $id = $data['operation'] ?? null;
        abort_unless(is_string($id) && preg_match('/\A[a-f0-9]{32}\z/', $id) && StudioHosting::eligible($s)
            && $s->server->type === 'whm' && filter_var($s->domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && preg_match('/\.[a-z]{2,63}\z/i', $s->domain), 422);
        $this->service = $s;
        $this->client = new WhmClient($s->server);
        $lock = Cache::lock('studio-file:'.$s->id, 600);
        abort_unless($lock->get(), 409);
        try {
            $snapshot = $this->snapshot();
            $cache = 'studio-site:'.$id;
            if ($op === 'build_check') {
                $this->artifacts();
                $key = bin2hex(random_bytes(32));
                abort_unless(Cache::add($cache, [$key, $data['revision'], $snapshot], 125), 409);
                return ['files' => array_keys($snapshot), 'domain' => $s->domain, 'plan' => $key];
            }
            if ($op === 'build_undo') {
                abort_unless(is_string($data['receipt'] ?? null), 409);
                try {
                    [$prior, $revision, $before, $digest] = json_decode(Crypt::decryptString($data['receipt']), true, 6, JSON_THROW_ON_ERROR);
                } catch (\Throwable) {
                    abort(409);
                }
                abort_unless($prior === $id && $revision === $data['revision'] && $snapshot === ['index.php' => $digest], 409);
                DB::transaction(fn () => $this->restore($id, $before, $digest, true), 1);
                abort_unless($this->snapshot() === $before, 502);
                return ['restored' => true];
            }
            $plan = Cache::pull($cache);
            abort_unless($op === 'build_publish' && $plan && $plan[0] === ($data['plan'] ?? null)
                && $plan[1] === $data['revision'], 409);
            if ($plan[2] !== $snapshot) {
                return ['unchanged' => true];
            }
            $limit = 'studio-publish:'.$s->id;
            abort_if(RateLimiter::tooManyAttempts($limit, 12), 429);
            RateLimiter::hit($limit, 3600);
            try {
                return $this->publish($data, $id, $snapshot);
            } catch (\Throwable $e) {
                if ($this->snapshot() === $snapshot) {
                    return ['unchanged' => true];
                }
                throw $e;
            }
        } finally {
            $lock->release();
        }
    }
}
