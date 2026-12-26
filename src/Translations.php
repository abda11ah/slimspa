<?php

declare(strict_types=1);

namespace Fulguleaf;

class Translations
{
    public const CACHE_TTL = 60;

    /** @var list<string>|null */
    private ?array $localeList = null;

    public function __construct(
        private readonly string $langDir,
        private readonly TranslationCache $cache
    ) {
    }

    public static function create(Config $config, ?TranslationCache $cache = null): self
    {
        if ($cache === null) {
            $cache = function_exists('apcu_fetch')
                ? new ApcuTranslationCache()
                : new ArrayTranslationCache();
        }
        return new self($config->langDir(), $cache);
    }

    /**
     * Locales are autodetected from the language files present in langDir
     * (e.g. lang/fr.php, lang/en.php, lang/de.php → ['de', 'en', 'fr']).
     *
     * @return list<string>
     */
    public function locales(): array
    {
        if ($this->localeList !== null) {
            return $this->localeList;
        }
        $dir = rtrim($this->langDir, '/');
        $found = [];
        if (is_dir($dir)) {
            $entries = @scandir($dir);
            if (is_array($entries)) {
                foreach ($entries as $entry) {
                    if (!is_string($entry)) {
                        continue;
                    }
                    if (preg_match('/^([A-Za-z]{2,3}(?:[-_][A-Za-z0-9]{2,8})?)\.php$/', $entry, $m)) {
                        $code = $m[1];
                        if (is_file($dir . '/' . $entry)) {
                            $found[$code] = $code;
                        }
                    }
                }
            }
        }
        $locales = array_values($found);
        sort($locales, SORT_STRING);
        $this->localeList = $locales;
        return $locales;
    }

    public function defaultLocale(): string
    {
        $locales = $this->locales();
        if (in_array('fr', $locales, true)) {
            return 'fr';
        }
        return $locales[0] ?? 'fr';
    }

    public function normalizeLocale(?string $locale): string
    {
        return (is_string($locale) && in_array($locale, $this->locales(), true))
            ? $locale
            : $this->defaultLocale();
    }

    public function label(string $locale): string
    {
        if (!in_array($locale, $this->locales(), true)) {
            return strtoupper(str_replace('_', ' ', $locale));
        }
        $all = $this->all($locale);
        if (isset($all['language_name']) && $all['language_name'] !== '') {
            return $all['language_name'];
        }
        return strtoupper(str_replace('_', ' ', $locale));
    }

    private function cacheKey(string $locale): string
    {
        return 'blogcms.lang.' . $locale;
    }

    /** @return array<string, string> */
    public function all(string $locale): array
    {
        $locale = $this->normalizeLocale($locale);
        $key = $this->cacheKey($locale);
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }
        $file = $this->fileFor($locale);
        // Missing/unreadable/corrupt locale file degrades to an empty map so the
        // requested -> other -> key fallback still runs; failed loads are not cached.
        if (!is_file($file) || !is_readable($file)) {
            return [];
        }
        try {
            $loaded = (new DataFile($file, 0644, 0755))->readStrict();
        } catch (\RuntimeException) {
            return [];
        }
        $data = [];
        foreach ($loaded as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $data[$k] = $v;
            }
        }
        $this->cache->set($key, $data, self::CACHE_TTL);
        return $data;
    }

    public function get(string $key, ?string $locale = null): string
    {
        $locale = $this->normalizeLocale($locale);
        $order = [$locale];
        $default = $this->defaultLocale();
        if ($default !== $locale) {
            $order[] = $default;
        }
        foreach ($this->locales() as $candidate) {
            if (!in_array($candidate, $order, true)) {
                $order[] = $candidate;
            }
        }
        foreach ($order as $candidate) {
            $all = $this->all($candidate);
            if (array_key_exists($key, $all)) {
                return $all[$key];
            }
        }
        return $key;
    }

    private function fileFor(string $locale): string
    {
        $locale = $this->normalizeLocale($locale);
        return rtrim($this->langDir, '/') . '/' . $locale . '.php';
    }

    /** @return list<string> */
    public function keys(): array
    {
        $keys = [];
        foreach ($this->locales() as $locale) {
            $keys = array_merge($keys, array_keys($this->all($locale)));
        }
        $keys = array_values(array_unique($keys));
        sort($keys);
        return $keys;
    }

    /** @param array<string, string> $values */
    public function save(string $locale, array $values): void
    {
        if (!in_array($locale, $this->locales(), true)) {
            throw new ValidationException('Invalid locale.');
        }
        $clean = [];
        $existing = $this->all($locale);
        foreach ($values as $k => $v) {
            if (!is_string($k) || !preg_match('/^[a-z0-9_]{1,64}$/', $k)) {
                continue;
            }
            $clean[$k] = trim((string) $v);
        }
        foreach ($existing as $k => $v) {
            if (!array_key_exists($k, $clean)) {
                $clean[$k] = $v;
            }
        }
        foreach ($this->locales() as $other) {
            if ($other === $locale) {
                continue;
            }
            foreach ($this->all($other) as $k => $v) {
                if (!array_key_exists($k, $clean)) {
                    $clean[$k] = $v;
                }
            }
        }
        ksort($clean);
        (new DataFile($this->fileFor($locale), 0644, 0755))->write($clean);
        $this->cache->delete($this->cacheKey($locale));
    }
}
