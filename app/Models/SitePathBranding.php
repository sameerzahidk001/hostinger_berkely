<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class SitePathBranding extends Model
{
    protected $table = 'site_path_brandings';

    protected $fillable = [
        'name',
        'path_prefix',
        'logo',
        'footer_logo',
        'login_hero',
        'menu_group',
        'home_url',
        'mail_from_address',
        'mail_from_name',
        'invoice_company_name',
        'invoice_address',
        'invoice_phone',
        'invoice_email',
        'invoice_website',
        'invoice_footer',
        'is_active',
        'custom_footer',
        'footer_menu_group',
        'footer_copyright',
        'footer_bg',
        'footer_text_color',
        'footer_title_color',
        'footer_social',
        'footer_whatsapp',
        'footer_widgets',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'custom_footer' => 'boolean',
        'footer_social' => 'array',
        'footer_whatsapp' => 'array',
        'footer_widgets' => 'array',
    ];

    public static function ensureTable(): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }

        try {
            if (! Schema::hasTable('site_path_brandings')) {
                Schema::create('site_path_brandings', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 120);
                    $table->string('path_prefix', 120)->unique();
                    $table->string('logo', 255)->nullable();
                    $table->string('menu_group', 120)->nullable();
                    $table->string('home_url', 255)->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->timestamps();
                });
            }

            self::ensureFooterColumns();
            self::ensureLoginHeroColumn();
            self::ensureFooterLogoColumn();
            self::ensureMailColumns();
            self::ensureInvoiceColumns();

            $ready = Schema::hasTable('site_path_brandings');

            return $ready;
        } catch (\Throwable $e) {
            $ready = Schema::hasTable('site_path_brandings');

            return $ready;
        }
    }

    public static function ensureLoginHeroColumn(): void
    {
        if (! Schema::hasTable('site_path_brandings')) {
            return;
        }

        try {
            if (! Schema::hasColumn('site_path_brandings', 'login_hero')) {
                Schema::table('site_path_brandings', function (Blueprint $table) {
                    $table->string('login_hero', 255)->nullable()->after('logo');
                });
            }
        } catch (\Throwable $e) {
            // keep additive & safe on partial schemas
        }
    }

    public static function ensureFooterColumns(): void
    {
        if (! Schema::hasTable('site_path_brandings')) {
            return;
        }

        $cols = [
            'custom_footer' => fn (Blueprint $t) => $t->boolean('custom_footer')->default(false),
            'footer_menu_group' => fn (Blueprint $t) => $t->string('footer_menu_group', 120)->nullable(),
            'footer_copyright' => fn (Blueprint $t) => $t->string('footer_copyright', 255)->nullable(),
            'footer_bg' => fn (Blueprint $t) => $t->string('footer_bg', 32)->nullable(),
            'footer_text_color' => fn (Blueprint $t) => $t->string('footer_text_color', 32)->nullable(),
            'footer_title_color' => fn (Blueprint $t) => $t->string('footer_title_color', 32)->nullable(),
            'footer_social' => fn (Blueprint $t) => $t->json('footer_social')->nullable(),
            'footer_whatsapp' => fn (Blueprint $t) => $t->json('footer_whatsapp')->nullable(),
            'footer_widgets' => fn (Blueprint $t) => $t->json('footer_widgets')->nullable(),
        ];

        foreach ($cols as $name => $adder) {
            try {
                if (! Schema::hasColumn('site_path_brandings', $name)) {
                    Schema::table('site_path_brandings', function (Blueprint $table) use ($adder) {
                        $adder($table);
                    });
                }
            } catch (\Throwable $e) {
                // keep additive & safe on partial schemas
            }
        }
    }

    public function usesCustomFooter(): bool
    {
        return (bool) ($this->custom_footer ?? false);
    }

    /**
     * @return list<array{label:string,url:string}>
     */
    public function footerWhatsappLinks(): array
    {
        $rows = is_array($this->footer_whatsapp) ? $this->footer_whatsapp : [];
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $url = trim((string) ($row['url'] ?? ''));
            $label = trim((string) ($row['label'] ?? ''));
            if ($url === '') {
                continue;
            }
            $out[] = [
                'label' => $label !== '' ? $label : 'WhatsApp',
                'url' => $url,
            ];
        }

        return $out;
    }

    /**
     * @return list<array{title:string,description:string,menu:string}>
     */
    public function footerWidgets(): array
    {
        try {
            self::ensureFooterColumns();
        } catch (\Throwable $e) {
            return [];
        }
        $rows = is_array($this->footer_widgets ?? null) ? $this->footer_widgets : [];
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));
            $menu = trim((string) ($row['menu'] ?? ''));
            if ($title === '' && $description === '' && $menu === '') {
                continue;
            }
            $out[] = [
                'title' => $title,
                'description' => $description,
                'menu' => $menu,
            ];
        }

        return $out;
    }

    public function footerSocialUrl(string $platform): string
    {
        $social = is_array($this->footer_social) ? $this->footer_social : [];

        return trim((string) ($social[$platform . '_url'] ?? $social[$platform] ?? ''));
    }

    public static function normalizePrefix(?string $prefix): string
    {
        $prefix = strtolower(trim((string) $prefix));
        $prefix = trim(str_replace('\\', '/', $prefix), '/');
        $prefix = preg_replace('#/+#', '/', $prefix) ?? $prefix;
        $parts = array_values(array_filter(explode('/', $prefix), fn ($p) => $p !== ''));
        $parts = array_map(fn ($p) => preg_replace('/[^a-z0-9\-]+/', '-', $p) ?: '', $parts);
        $parts = array_values(array_filter($parts, fn ($p) => $p !== '' && $p !== '-'));

        return implode('/', $parts);
    }

    public function matchesPath(string $path): bool
    {
        $prefix = self::normalizePrefix($this->path_prefix);
        if ($prefix === '') {
            return false;
        }

        $path = trim(str_replace('\\', '/', $path), '/');
        $path = strtolower($path);

        return $path === $prefix || str_starts_with($path, $prefix . '/');
    }

    public function resolvedHomeUrl(): string
    {
        $custom = trim((string) $this->home_url);
        if ($custom !== '') {
            // Never keep a mistaken /public/ segment in path-brand home links.
            $custom = preg_replace('#^(https?://[^/]+)/public(/|$)#i', '$1$2', $custom) ?: $custom;
            $custom = preg_replace('#^/public(/|$)#i', '/$1', $custom) ?: $custom;
            $custom = preg_replace('#/public/#i', '/', $custom) ?: $custom;

            if (preg_match('#^https?://#i', $custom)) {
                return rtrim($custom, '/') ?: $custom;
            }

            return url('/' . trim($custom, '/'));
        }

        $prefix = self::normalizePrefix($this->path_prefix);

        return $prefix !== '' ? url('/' . $prefix) : url('/');
    }

    public static function ensureInvoiceColumns(): void
    {
        if (! Schema::hasTable('site_path_brandings')) {
            return;
        }

        $columns = [
            'invoice_company_name' => 180,
            'invoice_address' => 255,
            'invoice_phone' => 80,
            'invoice_email' => 180,
            'invoice_website' => 180,
            'invoice_footer' => 500,
        ];

        try {
            foreach ($columns as $column => $length) {
                if (! Schema::hasColumn('site_path_brandings', $column)) {
                    Schema::table('site_path_brandings', function (Blueprint $table) use ($column, $length) {
                        $table->string($column, $length)->nullable();
                    });
                }
            }
        } catch (\Throwable $e) {
            // keep additive & safe on partial schemas
        }
    }

    public static function ensureMailColumns(): void
    {
        if (! Schema::hasTable('site_path_brandings')) {
            return;
        }

        try {
            if (! Schema::hasColumn('site_path_brandings', 'mail_from_address')) {
                Schema::table('site_path_brandings', function (Blueprint $table) {
                    $table->string('mail_from_address', 180)->nullable();
                });
            }
            if (! Schema::hasColumn('site_path_brandings', 'mail_from_name')) {
                Schema::table('site_path_brandings', function (Blueprint $table) {
                    $table->string('mail_from_name', 180)->nullable();
                });
            }
        } catch (\Throwable $e) {
            // keep additive & safe on partial schemas
        }
    }

    public static function ensureFooterLogoColumn(): void
    {
        if (! Schema::hasTable('site_path_brandings')) {
            return;
        }

        try {
            if (! Schema::hasColumn('site_path_brandings', 'footer_logo')) {
                Schema::table('site_path_brandings', function (Blueprint $table) {
                    $table->string('footer_logo', 255)->nullable()->after('logo');
                });
            }
        } catch (\Throwable $e) {
            try {
                if (! Schema::hasColumn('site_path_brandings', 'footer_logo')) {
                    \Illuminate\Support\Facades\DB::statement('ALTER TABLE site_path_brandings ADD footer_logo VARCHAR(255) NULL');
                }
            } catch (\Throwable $ignored) {
                // keep additive & safe on partial schemas
            }
        }
    }

    public function logoUrl(): ?string
    {
        return $this->mediaUrl($this->logo);
    }

    public function logoLocalPath(): ?string
    {
        $path = trim((string) ($this->logo ?? ''));
        if ($path === '') {
            return null;
        }

        $relative = str_contains($path, '/')
            ? ltrim($path, '/')
            : ('images/' . ltrim($path, '/'));
        $absolute = public_path($relative);

        return is_file($absolute) ? $absolute : null;
    }

    public function customFooterLogoUrl(): ?string
    {
        self::ensureFooterLogoColumn();

        return $this->mediaUrl($this->footer_logo ?? null);
    }

    public function footerLogoUrl(): ?string
    {
        $custom = $this->customFooterLogoUrl();
        if ($custom && $this->footerLogoBelongsToThisPath($custom)) {
            return $custom;
        }

        return $this->logoUrl();
    }

    /**
     * A path footer must not show another path's logo if the saved file was mixed up.
     */
    private function footerLogoBelongsToThisPath(string $url): bool
    {
        $prefix = self::normalizePrefix($this->path_prefix);
        $haystack = strtolower($url . ' ' . (string) ($this->footer_logo ?? ''));

        if ($prefix === 'events' || str_starts_with($prefix, 'events/')) {
            return ! str_contains($haystack, 'journal');
        }

        if ($prefix === 'journal' || str_starts_with($prefix, 'journal/') || $prefix === 'academic-journal' || str_starts_with($prefix, 'academic-journal/')) {
            return ! str_contains($haystack, 'events-logo') && ! str_contains($haystack, 'berkeley-events');
        }

        if ($prefix === 'consulting' || str_starts_with($prefix, 'consulting/')) {
            return ! str_contains($haystack, 'journal') && ! str_contains($haystack, 'events-logo') && ! str_contains($haystack, 'berkeley-events');
        }

        return true;
    }

    public function loginHeroUrl(): ?string
    {
        return $this->mediaUrl($this->login_hero ?? null);
    }

    private function mediaUrl(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
            return $path;
        }

        // Stored either as bare filename under images/ or as a full public-relative path.
        $relative = str_contains($path, '/')
            ? ltrim($path, '/')
            : ('images/' . ltrim($path, '/'));
        $url = asset($relative);
        $absolute = public_path($relative);
        if (is_file($absolute)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . filemtime($absolute);
        }

        return $url;
    }
}
