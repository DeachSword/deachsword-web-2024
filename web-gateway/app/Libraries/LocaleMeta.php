<?php

declare(strict_types=1);

namespace App\Libraries;

class LocaleMeta
{
    const MAPPINGS = [
        'en' => [
            'flag' => 'GB',
            'moment' => 'en-gb',
            'name' => 'English',
        ],
        'ja-jp' => [
            'flag' => 'JP',
            'html' => 'ja-jp',
            'moment' => 'ja',
            'name' => '日本語',
        ],
        'zh-tw' => [
            'flag' => 'TW',
            'moment' => 'zh-tw',
            'html' => 'zh-tw',
            'name' => '繁體中文（台灣）',
        ]
    ];

    private $data;
    private $locale;

    /**
     * Return cached instance of specified locale.
     *
     * Only valid locale listed as key in MAPPINGS constant is accepted.
     * Passing in invalid locale will result in error.
     */
    public static function find(string $locale): self
    {
        static $instances = [];
        $instances[$locale] = $instances[$locale] ?? new static($locale);
        return $instances[$locale];
    }

    public static function isValid(?string $locale): bool
    {
        return isset(static::MAPPINGS[$locale]);
    }

    public static function sanitizeCode(?string $locale): ?string
    {
        if ($locale === null) {
            return null;
        }

        $ret = strtolower($locale);

        return static::isValid($ret) ? $ret : null;
    }

    public function __construct($locale)
    {
        $this->locale = $locale;
        $this->data = static::MAPPINGS[$locale];
    }

    public function flag(): string
    {
        return $this->data['flag'];
    }

    public function html(): string
    {
        return $this->data['html'] ?? $this->locale;
    }

    public function laravelPlural(): string
    {
        return $this->data['laravelPlural'] ?? $this->locale;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function moment(): string
    {
        return $this->data['moment'] ?? $this->locale;
    }

    public function name(): string
    {
        return $this->data['name'];
    }
}