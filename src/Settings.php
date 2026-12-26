<?php

declare(strict_types=1);

namespace Fulguleaf;

class Settings
{
    public const DEFAULTS = [
        'theme' => 'default',
        'captcha_provider' => '',
        'captcha_site_key' => '',
        'login_captcha_enabled' => '0',
        'header_html' => '',
        'footer_html' => '',
        'logo_filename' => '',
        'sitemap_in_menu' => '1',
        'downloads_in_menu' => '1',
        'items_per_page' => '6',
        'mobile_menu_position' => 'right',
    ];

    public static function mobileMenuPosition(?string $value): string
    {
        $position = strtolower(trim((string) $value));
        return in_array($position, ['left', 'right'], true) ? $position : 'right';
    }

    public static function itemsPerPageValue(string $value): int
    {
        $n = (int) $value;
        if ($n < 1) {
            return 6;
        }
        return min($n, 100);
    }

    public static function bool(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
    }

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, string> */
    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT key, value FROM settings');
        $out = self::DEFAULTS;
        foreach ($rows as $row) {
            if (is_string($row['key'] ?? null)) {
                $out[$row['key']] = (string) ($row['value'] ?? '');
            }
        }
        return $out;
    }

    public function get(string $key, ?string $default = null): string
    {
        $all = $this->all();
        if (array_key_exists($key, $all)) {
            return $all[$key];
        }
        return $default ?? (self::DEFAULTS[$key] ?? '');
    }

    public function set(string $key, string $value): void
    {
        $updated = $this->db->execute('UPDATE settings SET value = ? WHERE key = ?', [$value, $key]);
        if ($updated === 0) {
            $exists = $this->db->fetchOne('SELECT key FROM settings WHERE key = ?', [$key]);
            if ($exists === null) {
                $this->db->execute('INSERT INTO settings (key, value) VALUES (?, ?)', [$key, $value]);
            }
        }
    }

    /** @return list<string> */
    public static function themes(): array
    {
        return ['default', 'light', 'dark', 'sepia', 'ocean', 'forest'];
    }

    public static function resolveTheme(?string $value): string
    {
        return in_array($value, self::themes(), true) ? (string) $value : 'default';
    }
}
