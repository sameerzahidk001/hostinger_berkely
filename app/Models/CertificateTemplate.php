<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CertificateTemplate extends Model
{
    protected $table = 'certificate_templates';

    public const DEFAULT_BG = 'certificates/assets/berkeley-certificate-bg.png';

    public const DEFAULT_BG_LANDSCAPE = 'certificates/assets/berkeley-certificate-bg-landscape.png';

    protected $fillable = [
        'name',
        'module',
        'cert_type',
        'eyebrow',
        'title',
        'school_name',
        'intro_line',
        'completion_line',
        'heading_line',
        'certify_line',
        'body_text',
        'orientation',
        'primary_color',
        'accent_color',
        'background_path',
        'logo_path',
        'seal_path',
        'signer_left_name',
        'signer_left_title',
        'signer_left_signature',
        'signer_right_name',
        'signer_right_title',
        'signer_right_signature',
        'footer_org_line',
        'footer_email',
        'footer_website',
        'verify_heading',
        'default_duration',
        'default_cpd_hours',
        'default_total_hours',
        'default_cpe_credits',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        if (! Schema::hasTable('certificate_templates')) {
            Schema::create('certificate_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 255);
                $table->string('eyebrow', 255)->nullable();
                $table->string('title', 255)->nullable();
                $table->string('school_name', 255)->nullable();
                $table->string('intro_line', 500)->nullable();
                $table->string('completion_line', 500)->nullable();
                $table->string('heading_line', 255)->nullable();
                $table->string('certify_line', 255)->nullable();
                $table->text('body_text')->nullable();
                $table->string('orientation', 20)->default('portrait');
                $table->string('primary_color', 20)->nullable();
                $table->string('accent_color', 20)->nullable();
                $table->string('background_path', 500)->nullable();
                $table->string('logo_path', 500)->nullable();
                $table->string('seal_path', 500)->nullable();
                $table->string('signer_left_name', 255)->nullable();
                $table->string('signer_left_title', 255)->nullable();
                $table->string('signer_left_signature', 500)->nullable();
                $table->string('signer_right_name', 255)->nullable();
                $table->string('signer_right_title', 255)->nullable();
                $table->string('signer_right_signature', 500)->nullable();
                $table->string('footer_org_line', 500)->nullable();
                $table->string('footer_email', 255)->nullable();
                $table->string('footer_website', 255)->nullable();
                $table->string('verify_heading', 255)->nullable();
                $table->string('default_duration', 255)->nullable();
                $table->string('default_cpd_hours', 100)->nullable();
                $table->string('default_total_hours', 100)->nullable();
                $table->string('default_cpe_credits', 100)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->boolean('is_default')->default(false)->index();
                $table->timestamps();
            });
        }

        static::ensureColumns();
        static::ensureDefault();

        return Schema::hasTable('certificate_templates');
    }

    public static function ensureColumns(): void
    {
        if (! Schema::hasTable('certificate_templates')) {
            return;
        }

        $adds = [
            'heading_line' => fn (Blueprint $t) => $t->string('heading_line', 255)->nullable(),
            'certify_line' => fn (Blueprint $t) => $t->string('certify_line', 255)->nullable(),
            'body_text' => fn (Blueprint $t) => $t->text('body_text')->nullable(),
            'background_path' => fn (Blueprint $t) => $t->string('background_path', 500)->nullable(),
            'logo_path' => fn (Blueprint $t) => $t->string('logo_path', 500)->nullable(),
            'seal_path' => fn (Blueprint $t) => $t->string('seal_path', 500)->nullable(),
            'signer_left_name' => fn (Blueprint $t) => $t->string('signer_left_name', 255)->nullable(),
            'signer_left_title' => fn (Blueprint $t) => $t->string('signer_left_title', 255)->nullable(),
            'signer_left_signature' => fn (Blueprint $t) => $t->string('signer_left_signature', 500)->nullable(),
            'signer_right_name' => fn (Blueprint $t) => $t->string('signer_right_name', 255)->nullable(),
            'signer_right_title' => fn (Blueprint $t) => $t->string('signer_right_title', 255)->nullable(),
            'signer_right_signature' => fn (Blueprint $t) => $t->string('signer_right_signature', 500)->nullable(),
            'footer_org_line' => fn (Blueprint $t) => $t->string('footer_org_line', 500)->nullable(),
            'footer_email' => fn (Blueprint $t) => $t->string('footer_email', 255)->nullable(),
            'footer_website' => fn (Blueprint $t) => $t->string('footer_website', 255)->nullable(),
            'verify_heading' => fn (Blueprint $t) => $t->string('verify_heading', 255)->nullable(),
            'default_duration' => fn (Blueprint $t) => $t->string('default_duration', 255)->nullable(),
            'default_cpd_hours' => fn (Blueprint $t) => $t->string('default_cpd_hours', 100)->nullable(),
            'default_total_hours' => fn (Blueprint $t) => $t->string('default_total_hours', 100)->nullable(),
            'default_cpe_credits' => fn (Blueprint $t) => $t->string('default_cpe_credits', 100)->nullable(),
            'module' => fn (Blueprint $t) => $t->string('module', 20)->default('school')->index(),
            'cert_type' => fn (Blueprint $t) => $t->string('cert_type', 80)->nullable(),
        ];

        foreach ($adds as $col => $cb) {
            if (! Schema::hasColumn('certificate_templates', $col)) {
                Schema::table('certificate_templates', $cb);
            }
        }
    }

    public function scopeForSchool($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('module')->orWhere('module', '')->orWhere('module', 'school');
        });
    }

    public function scopeForEvents($query)
    {
        return $query->where('module', 'events');
    }

    public static function berkeleyDefaults(): array
    {
        return [
            'name' => 'Berkeley Certificate of Completion',
            'eyebrow' => 'CERTIFICATE',
            'title' => 'OF COMPLETION',
            'heading_line' => 'CERTIFICATE OF COMPLETION',
            'certify_line' => 'This is to certify',
            'school_name' => 'Berkeley School of Business, Arts & Sciences',
            'intro_line' => '',
            'completion_line' => '',
            'body_text' => 'having attended and successfully completed the training programme, has been awarded this certificate in',
            'orientation' => 'landscape',
            'primary_color' => '#6b1d2a',
            'accent_color' => '#c5a46a',
            'background_path' => self::DEFAULT_BG,
            'signer_left_name' => 'Edward Moroch',
            'signer_left_title' => 'Chairman of Council',
            'signer_right_name' => 'Arthur Davies',
            'signer_right_title' => 'Principal & President',
            'footer_org_line' => 'Berkeley School of Business, Arts & Sciences Ltd. | UKPRN: 10101119',
            'footer_email' => 'Registrar@eduberkeley.com',
            'footer_website' => 'www.eduberkeley.com',
            'verify_heading' => 'CERTIFICATE VERIFICATION',
            'is_active' => true,
            'is_default' => true,
        ];
    }

    public static function ensureDefault(): ?self
    {
        if (! Schema::hasTable('certificate_templates')) {
            return null;
        }

        $existing = static::query()->orderByDesc('is_default')->orderBy('id')->first();
        if ($existing) {
            static::fillEmptyBerkeleyFields($existing);
            if (! $existing->is_default) {
                $existing->is_default = true;
                $existing->save();
            }

            return $existing;
        }

        return static::query()->create(static::berkeleyDefaults());
    }

    public static function fillEmptyBerkeleyFields(self $template): void
    {
        $changed = false;
        foreach (static::berkeleyDefaults() as $key => $value) {
            if (in_array($key, ['name', 'is_default', 'is_active'], true)) {
                continue;
            }
            $current = $template->{$key} ?? null;
            if (($current === null || $current === '') && $value !== null && $value !== '') {
                $template->{$key} = $value;
                $changed = true;
            }
        }
        if ($changed) {
            $template->save();
        }
    }

    public static function activeOptions()
    {
        static::ensureTable();

        return static::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public function markAsDefault(): void
    {
        static::query()->where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->is_default = true;
        $this->save();
    }

    public function schoolName(): string
    {
        $v = trim((string) $this->school_name);

        return $v !== '' ? $v : 'Berkeley School of Business, Arts & Sciences';
    }

    public function headingText(): string
    {
        $v = trim((string) $this->heading_line);
        if ($v !== '') {
            return $v;
        }
        $parts = array_filter([trim((string) $this->eyebrow), trim((string) $this->title)]);

        return $parts ? implode(' ', $parts) : 'CERTIFICATE OF COMPLETION';
    }

    public function titleText(): string
    {
        return $this->headingText();
    }

    public function certifyText(): string
    {
        if (! Schema::hasColumn('certificate_templates', 'certify_line')) {
            return 'This is to certify';
        }
        $v = trim((string) $this->certify_line);

        return $v !== '' ? $v : 'This is to certify';
    }

    public function bodyText(): string
    {
        $v = trim((string) $this->body_text);
        if ($v !== '') {
            return $v;
        }
        $legacy = trim(trim((string) $this->intro_line) . ' ' . trim((string) $this->completion_line));

        return $legacy !== ''
            ? $legacy
            : 'having attended and successfully completed the training programme, has been awarded this certificate in';
    }

    public function paperOrientation(): string
    {
        return strtolower((string) $this->orientation) === 'landscape' ? 'landscape' : 'portrait';
    }

    public function resolvedBackgroundPath(): string
    {
        static::ensureDefaultBackgroundFile();
        $v = trim((string) $this->background_path);
        if ($this->paperOrientation() === 'landscape') {
            $candidate = $v !== '' ? $v : self::DEFAULT_BG;
            $absolute = $this->absolutePublicFile($candidate);
            $portraitFile = false;
            if ($absolute && function_exists('getimagesize')) {
                $size = @getimagesize($absolute);
                $portraitFile = is_array($size) && (($size[1] ?? 0) > ($size[0] ?? 0));
            }
            if ($candidate === self::DEFAULT_BG || $portraitFile || ! $absolute) {
                return self::DEFAULT_BG_LANDSCAPE;
            }

            return $candidate;
        }

        $candidate = $v !== '' ? $v : self::DEFAULT_BG;
        if ($candidate === self::DEFAULT_BG_LANDSCAPE) {
            return self::DEFAULT_BG;
        }
        $absolute = $this->absolutePublicFile($candidate);
        if (! $absolute) {
            return self::DEFAULT_BG;
        }
        if (function_exists('getimagesize')) {
            $size = @getimagesize($absolute);
            if (is_array($size) && (($size[0] ?? 0) > ($size[1] ?? 0))) {
                return self::DEFAULT_BG;
            }
        }

        return $candidate;
    }

    public static function ensureDefaultBackgroundFile(): void
    {
        $rel = self::DEFAULT_BG;
        $dest = public_path($rel);
        if (is_file($dest) && filesize($dest) > 32) {
            return;
        }
        $sources = [
            base_path('public/' . $rel),
            base_path($rel),
        ];
        foreach ($sources as $src) {
            if ($src && $src !== $dest && is_file($src) && filesize($src) > 32) {
                $dir = dirname($dest);
                if (! is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                @copy($src, $dest);

                return;
            }
        }
    }

    public function absolutePublicFile(?string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', trim((string) $path)), '/');
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }
        $candidates = [
            public_path($path),
            base_path('public/' . $path),
            base_path($path),
        ];
        $doc = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', (string) $_SERVER['DOCUMENT_ROOT']), '/') : '';
        if ($doc !== '') {
            $candidates[] = $doc . '/' . $path;
        }
        foreach ($candidates as $abs) {
            if ($abs && is_file($abs) && filesize($abs) > 32) {
                return $abs;
            }
        }

        return null;
    }

    public function uploadedImagePath(string $slot): string
    {
        $column = match ($slot) {
            'background' => 'background_path',
            'logo' => 'logo_path',
            'seal' => 'seal_path',
            default => '',
        };
        if ($column === '') {
            return '';
        }

        $stored = trim((string) $this->{$column});
        $storedIsDefault = $stored === ''
            || str_contains(str_replace('\\', '/', $stored), 'certificates/assets/');
        if (! $storedIsDefault && $this->absolutePublicFile($stored)) {
            return $stored;
        }

        $found = $this->newestTemplateUpload($slot);
        if ($found !== '') {
            return $found;
        }

        return $storedIsDefault ? '' : $stored;
    }

    public function eventArtworkPath(string $slot, ?string $orientation = null): string
    {
        $own = $this->uploadedImagePath($slot);
        if ($own !== '' && ! str_contains(str_replace('\\', '/', $own), 'certificates/assets/') && $this->absolutePublicFile($own)) {
            return $own;
        }

        $want = strtolower((string) $orientation) === 'landscape' ? 'landscape' : 'portrait';
        $best = '';
        $bestTime = 0;
        try {
            $others = static::query()
                ->when(Schema::hasColumn('certificate_templates', 'module'), function ($query) {
                    $query->where('module', 'events');
                })
                ->orderByDesc('id')
                ->get();
        } catch (\Throwable $e) {
            return '';
        }

        foreach ($others as $other) {
            if ($slot === 'background' && $other->paperOrientation() !== $want) {
                continue;
            }
            $path = $other->uploadedImagePath($slot);
            if ($path === '' || str_contains(str_replace('\\', '/', $path), 'certificates/assets/')) {
                continue;
            }
            $abs = $other->absolutePublicFile($path);
            if (! $abs) {
                continue;
            }
            $mtime = (int) (@filemtime($abs) ?: 0);
            if ($mtime >= $bestTime) {
                $bestTime = $mtime;
                $best = $path;
            }
        }

        return $best;
    }

    private function newestTemplateUpload(string $slot): string
    {
        if (! $this->id) {
            return '';
        }
        $prefix = match ($slot) {
            'background' => 'background_path',
            'logo' => 'logo_path',
            'seal' => 'seal_path',
            default => '',
        };
        if ($prefix === '') {
            return '';
        }

        $patterns = [
            'certificates/templates/' . $this->id . '/' . $prefix . '-*',
            'certificates/templates/events-' . $prefix . '-' . $this->id . '-*',
            'certificates/templates/' . $prefix . '-' . $this->id . '-*',
        ];
        $bestRel = '';
        $bestTime = 0;
        foreach ($patterns as $pattern) {
            foreach ($this->publicGlob($pattern) as $abs) {
                $name = basename($abs);
                if (str_contains($name, '-src.') || ! is_file($abs) || filesize($abs) < 32) {
                    continue;
                }
                $ext = strtolower((string) pathinfo($abs, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    continue;
                }
                $mtime = (int) (@filemtime($abs) ?: 0);
                if ($mtime >= $bestTime) {
                    $bestTime = $mtime;
                    $bestRel = $this->relativePublicPath($abs);
                }
            }
        }

        return $bestRel;
    }

    /**
     * @return list<string>
     */
    private function publicGlob(string $pattern): array
    {
        $roots = [public_path(), base_path('public'), base_path()];
        $doc = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', (string) $_SERVER['DOCUMENT_ROOT']), '/') : '';
        if ($doc !== '') {
            $roots[] = $doc;
        }
        $found = [];
        foreach (array_unique($roots) as $root) {
            $matches = glob(rtrim(str_replace('\\', '/', (string) $root), '/') . '/' . $pattern) ?: [];
            foreach ($matches as $match) {
                $found[] = $match;
            }
        }

        return $found;
    }

    private function relativePublicPath(string $absolute): string
    {
        $absolute = str_replace('\\', '/', $absolute);
        $roots = [public_path(), base_path('public'), base_path()];
        $doc = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', (string) $_SERVER['DOCUMENT_ROOT']), '/') : '';
        if ($doc !== '') {
            $roots[] = $doc;
        }
        foreach ($roots as $root) {
            $root = rtrim(str_replace('\\', '/', (string) $root), '/');
            if ($root !== '' && str_starts_with($absolute, $root . '/')) {
                return ltrim(substr($absolute, strlen($root)), '/');
            }
        }

        return ltrim($absolute, '/');
    }

    public function imageViewUrl(?string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', trim((string) $path)), '/');
        if ($path === '') {
            return null;
        }
        $absolute = $this->absolutePublicFile($path);
        if (! $absolute) {
            return null;
        }

        $url = '/' . ltrim($path, '/');
        $mtime = (int) (@filemtime($absolute) ?: 0);
        if ($mtime > 0) {
            $url .= '?v=' . $mtime;
        }

        return $url;
    }

    public function adminImageUrl(string $slot): ?string
    {
        if (! $this->exists || ! $this->id) {
            return $slot === 'background' ? $this->imageViewUrl($this->resolvedBackgroundPath()) : null;
        }
        $rel = $this->slotPath($slot);
        if ($rel === '' || ! $this->absolutePublicFile($rel)) {
            return null;
        }

        return route('admin.certificates.templates.image', [
            'id' => $this->id,
            'slot' => $slot,
            'v' => optional($this->updated_at)->timestamp ?? time(),
        ]);
    }

    public function slotPath(string $slot): string
    {
        return match ($slot) {
            'background' => $this->resolvedBackgroundPath(),
            'logo' => trim((string) $this->logo_path),
            'seal' => trim((string) $this->seal_path),
            'signer_left' => trim((string) $this->signer_left_signature),
            'signer_right' => trim((string) $this->signer_right_signature),
            default => '',
        };
    }
}
