<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\SitePathBranding;
use App\Services\PathSectionSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SitePathBrandingController extends Controller
{
    public function index()
    {
        SitePathBranding::ensureTable();
        $rows = SitePathBranding::query()->orderBy('path_prefix')->orderBy('id')->get();

        return view('admin.settings.path-branding.index', compact('rows'));
    }

    public function ensureDefaults(PathSectionSetupService $setup)
    {
        $setup->ensureDefaults(true);

        return redirect()->route('admin.path-branding.index')
            ->with('success', 'Journal + Events hubs ready (blank pages, menus, logos, path branding). Edit anytime under Pages / Menu / Path Branding.');
    }

    public function create()
    {
        SitePathBranding::ensureTable();
        $menuGroups = Menu::query()->whereNotNull('menu_group')->pluck('menu_group')->unique()->filter()->values();
        $row = new SitePathBranding([
            'is_active' => true,
            'path_prefix' => 'journal',
            'name' => 'Academic Journal',
            'home_url' => '/journal',
        ]);

        return view('admin.settings.path-branding.form', compact('row', 'menuGroups'));
    }

    public function store(Request $request)
    {
        SitePathBranding::ensureTable();
        $data = $this->validated($request);
        $data['path_prefix'] = SitePathBranding::normalizePrefix($data['path_prefix'] ?? '');

        if ($data['path_prefix'] === '') {
            return back()->withInput()->with('fail', 'Path prefix is required (example: journal).');
        }

        if (SitePathBranding::query()->where('path_prefix', $data['path_prefix'])->exists()) {
            return back()->withInput()->with('fail', 'That path prefix already has branding.');
        }

        SitePathBranding::ensureLoginHeroColumn();
        SitePathBranding::ensureFooterLogoColumn();
        SitePathBranding::ensureMailColumns();
        SitePathBranding::ensureInvoiceColumns();
        if ($logo = $this->receivedUpload($request, 'logo_file')) {
            $data['logo'] = $this->storeLogo($logo);
        }
        if ($footerLogo = $this->receivedUpload($request, 'footer_logo_file')) {
            if (! $this->footerLogoColumnReady()) {
                return back()->withInput()->with('fail', 'Footer logo could not be saved because the footer logo field is not available yet.');
            }
            $data['footer_logo'] = $this->storeLogo($footerLogo);
        }
        if ($hero = $this->receivedUpload($request, 'login_hero_file')) {
            $data['login_hero'] = $this->storeLoginHero($hero);
        }

        $row = SitePathBranding::create($data);

        return redirect()->route('admin.path-branding.edit', $row->id)
            ->with('success', 'Path branding saved. Pages under /' . $data['path_prefix'] . ' will use this logo and menu.');
    }

    public function edit(string $id)
    {
        SitePathBranding::ensureTable();
        $row = SitePathBranding::query()->findOrFail($id);
        $menuGroups = Menu::query()->whereNotNull('menu_group')->pluck('menu_group')->unique()->filter()->values();

        return view('admin.settings.path-branding.form', compact('row', 'menuGroups'));
    }

    public function update(Request $request, string $id)
    {
        SitePathBranding::ensureTable();
        $row = SitePathBranding::query()->findOrFail($id);
        $data = $this->validated($request);
        $data['path_prefix'] = SitePathBranding::normalizePrefix($data['path_prefix'] ?? '');

        if ($data['path_prefix'] === '') {
            return back()->withInput()->with('fail', 'Path prefix is required (example: journal).');
        }

        $duplicate = SitePathBranding::query()
            ->where('path_prefix', $data['path_prefix'])
            ->where('id', '!=', $row->id)
            ->exists();
        if ($duplicate) {
            return back()->withInput()->with('fail', 'That path prefix already has branding.');
        }

        SitePathBranding::ensureLoginHeroColumn();
        SitePathBranding::ensureFooterLogoColumn();
        SitePathBranding::ensureMailColumns();
        SitePathBranding::ensureInvoiceColumns();
        if ($logo = $this->receivedUpload($request, 'logo_file')) {
            $data['logo'] = $this->storeLogo($logo);
        }
        if ($footerLogo = $this->receivedUpload($request, 'footer_logo_file')) {
            if (! $this->footerLogoColumnReady()) {
                return back()->withInput()->with('fail', 'Footer logo could not be saved because the footer logo field is not available yet.');
            }
            $data['footer_logo'] = $this->storeLogo($footerLogo);
        } elseif ($request->boolean('remove_footer_logo')) {
            $data['footer_logo'] = null;
        }
        if ($hero = $this->receivedUpload($request, 'login_hero_file')) {
            $data['login_hero'] = $this->storeLoginHero($hero);
        } elseif ($request->boolean('remove_login_hero')) {
            $data['login_hero'] = null;
        }

        $row->fill($data)->save();
        $row->refresh();

        $message = 'Path branding updated.';
        if (! empty($data['footer_logo'])) {
            $message = 'Path branding updated. Footer logo saved.';
        } elseif ($request->boolean('remove_footer_logo')) {
            $message = 'Path branding updated. Footer logo removed.';
        }

        return redirect()->route('admin.path-branding.edit', $row->id)
            ->with('success', $message);
    }

    public function destroy(string $id)
    {
        SitePathBranding::ensureTable();
        $row = SitePathBranding::query()->findOrFail($id);
        $row->delete();

        return redirect()->route('admin.path-branding.index')
            ->with('success', 'Path branding removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        SitePathBranding::ensureFooterColumns();
        SitePathBranding::ensureLoginHeroColumn();
        SitePathBranding::ensureFooterLogoColumn();
        SitePathBranding::ensureMailColumns();
        SitePathBranding::ensureInvoiceColumns();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'path_prefix' => 'required|string|max:120',
            'menu_group' => 'nullable|string|max:120',
            'home_url' => 'nullable|string|max:255',
            'mail_from_address' => 'nullable|email|max:180',
            'mail_from_name' => 'nullable|string|max:180',
            'invoice_company_name' => 'nullable|string|max:180',
            'invoice_address' => 'nullable|string|max:255',
            'invoice_phone' => 'nullable|string|max:80',
            'invoice_email' => 'nullable|email|max:180',
            'invoice_website' => 'nullable|string|max:180',
            'invoice_footer' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
            'logo_file' => 'nullable|file|mimes:jpeg,png,jpg,webp,svg|max:300',
            'footer_logo_file' => 'nullable|file|mimes:jpeg,png,jpg,webp,svg|max:300',
            'remove_footer_logo' => 'nullable|boolean',
            'login_hero_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_login_hero' => 'nullable|boolean',
            'custom_footer' => 'nullable|boolean',
            'footer_menu_group' => 'nullable|string|max:120',
            'footer_copyright' => 'nullable|string|max:255',
            'footer_bg' => 'nullable|string|max:32',
            'footer_text_color' => 'nullable|string|max:32',
            'footer_title_color' => 'nullable|string|max:32',
            'footer_social' => 'nullable|array',
            'footer_social.*' => 'nullable|string|max:500',
            'wa_label' => 'nullable|array',
            'wa_label.*' => 'nullable|string|max:80',
            'wa_url' => 'nullable|array',
            'wa_url.*' => 'nullable|string|max:500',
            'widget_title' => 'nullable|array',
            'widget_title.*' => 'nullable|string|max:100',
            'widget_description' => 'nullable|array',
            'widget_description.*' => 'nullable|string|max:2000',
            'widget_menu' => 'nullable|array',
            'widget_menu.*' => 'nullable|string|max:120',
        ]);

        $data = $validator->validate();
        $data['is_active'] = $request->boolean('is_active');
        $data['custom_footer'] = $request->boolean('custom_footer');
        $data['menu_group'] = trim((string) ($data['menu_group'] ?? '')) ?: null;
        $data['home_url'] = trim((string) ($data['home_url'] ?? '')) ?: null;
        $data['mail_from_address'] = trim((string) ($data['mail_from_address'] ?? '')) ?: null;
        $data['mail_from_name'] = trim((string) ($data['mail_from_name'] ?? '')) ?: null;
        if (! \Illuminate\Support\Facades\Schema::hasColumn('site_path_brandings', 'mail_from_address')) {
            unset($data['mail_from_address'], $data['mail_from_name']);
        }
        foreach (['invoice_company_name', 'invoice_address', 'invoice_phone', 'invoice_email', 'invoice_website', 'invoice_footer'] as $invoiceField) {
            $data[$invoiceField] = trim((string) ($data[$invoiceField] ?? '')) ?: null;
            if (! \Illuminate\Support\Facades\Schema::hasColumn('site_path_brandings', $invoiceField)) {
                unset($data[$invoiceField]);
            }
        }
        $data['footer_menu_group'] = trim((string) ($data['footer_menu_group'] ?? '')) ?: null;
        $data['footer_copyright'] = trim((string) ($data['footer_copyright'] ?? '')) ?: null;
        $data['footer_bg'] = trim((string) ($data['footer_bg'] ?? '')) ?: null;
        $data['footer_text_color'] = trim((string) ($data['footer_text_color'] ?? '')) ?: null;
        $data['footer_title_color'] = trim((string) ($data['footer_title_color'] ?? '')) ?: null;

        $socialIn = (array) $request->input('footer_social', []);
        $social = [];
        foreach (['facebook', 'twitter', 'instagram', 'linkedin', 'youtube', 'tiktok'] as $platform) {
            $url = trim((string) ($socialIn[$platform . '_url'] ?? ''));
            if ($url !== '') {
                $social[$platform . '_url'] = $url;
            }
        }
        $data['footer_social'] = $social !== [] ? $social : null;

        $wa = [];
        $labels = (array) $request->input('wa_label', []);
        $urls = (array) $request->input('wa_url', []);
        $max = max(count($labels), count($urls), 3);
        for ($i = 0; $i < $max; $i++) {
            $url = trim((string) ($urls[$i] ?? ''));
            if ($url === '') {
                continue;
            }
            $wa[] = [
                'label' => trim((string) ($labels[$i] ?? '')) ?: ('WhatsApp ' . ($i + 1)),
                'url' => $url,
            ];
        }
        $data['footer_whatsapp'] = $wa !== [] ? $wa : null;

        $widgets = [];
        $widgetTitles = (array) $request->input('widget_title', []);
        $widgetDescriptions = (array) $request->input('widget_description', []);
        $widgetMenus = (array) $request->input('widget_menu', []);
        $widgetMax = max(count($widgetTitles), count($widgetDescriptions), count($widgetMenus), 4);
        for ($i = 0; $i < $widgetMax; $i++) {
            $title = trim((string) ($widgetTitles[$i] ?? ''));
            $description = trim((string) ($widgetDescriptions[$i] ?? ''));
            $menu = trim((string) ($widgetMenus[$i] ?? ''));
            if ($title === '' && $description === '' && $menu === '') {
                continue;
            }
            $widgets[] = [
                'title' => $title,
                'description' => $description,
                'menu' => $menu,
            ];
        }
        $data['footer_widgets'] = $widgets !== [] ? $widgets : null;

        unset($data['wa_label'], $data['wa_url'], $data['widget_title'], $data['widget_description'], $data['widget_menu'], $data['login_hero_file'], $data['remove_login_hero'], $data['footer_logo_file'], $data['remove_footer_logo']);

        return $data;
    }

    private function footerLogoColumnReady(): bool
    {
        SitePathBranding::ensureFooterLogoColumn();

        return \Illuminate\Support\Facades\Schema::hasColumn('site_path_brandings', 'footer_logo');
    }

    private function receivedUpload(Request $request, string $key)
    {
        $file = $request->file($key);
        if ($file && $file->isValid()) {
            return $file;
        }
        if ($request->files->has($key)) {
            $message = $file ? $file->getErrorMessage() : 'The file did not reach the server.';
            throw \Illuminate\Validation\ValidationException::withMessages([
                $key => $message,
            ]);
        }

        return null;
    }

    private function storeLogo($file): string
    {
        $fileName = generateFileName($file, 'path-brand-');
        $destination = public_path('images');
        if (! is_dir($destination)) {
            @mkdir($destination, 0775, true);
        }

        // Store as-is — ImageOptimizationService GD recompress corrupts PNG logos
        // (transparency / palette). Path logos are already small (max 300KB).
        assert_image_upload_size($file, 300);
        if (! is_dir($destination)) {
            @mkdir($destination, 0755, true);
        }
        $file->move($destination, $fileName);
        persist_moved_upload($destination, $fileName);

        return $fileName;
    }

    private function storeLoginHero($file): string
    {
        $fileName = generateFileName($file, 'login-hero-');
        $destination = public_path('images');
        if (! is_dir($destination)) {
            @mkdir($destination, 0755, true);
        }
        if (function_exists('public_upload_move')) {
            public_upload_move($file, $destination, $fileName);
        } else {
            $file->move($destination, $fileName);
            if (function_exists('persist_moved_upload')) {
                persist_moved_upload($destination, $fileName);
            }
        }

        return $fileName;
    }
}
