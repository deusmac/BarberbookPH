<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Site-wide settings. Visitors never choose a theme; the owner or admin does. */
class Site
{
    public const THEMES = [
        'brutal' => 'Brutal: bold blue and yellow, thick black outlines',
        'claude' => 'Claude: warm beige and terracotta, serif headings',
        'clay' => 'Clay: soft blue and gold, rounded shapes',
    ];

    public static function theme(): string
    {
        try {
            $t = DB::table('settings')->where('key', 'theme')->value('value');
        } catch (\Throwable) {
            $t = null;
        }

        return array_key_exists((string) $t, self::THEMES) ? $t : 'brutal';
    }

    public static function setTheme(string $theme): void
    {
        abort_unless(array_key_exists($theme, self::THEMES), 422);
        DB::table('settings')->updateOrInsert(['key' => 'theme'], ['value' => $theme, 'updated_at' => now(), 'created_at' => now()]);
    }
}
