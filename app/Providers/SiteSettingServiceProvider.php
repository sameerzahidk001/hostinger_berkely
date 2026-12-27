<?php

namespace App\Providers;

use App\Models\Menu;
use App\Models\SiteSettings;
use App\Models\Widget;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class SiteSettingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            static $shared = null;
            if ($shared === null) {
                $settings = SiteSettings::query()->first();
                $menus = $this->menusForCurrentRequest($settings);
                $shared = [
                    'settings' => $settings,
                    'widgets' => Widget::all(),
                    'menus' => $menus,
                ];
            }
            foreach ($shared as $key => $value) {
                if (! $view->offsetExists($key)) {
                    $view->with($key, $value);
                }
            }
        });
    }

    private function menusForCurrentRequest(?SiteSettings $settings)
    {
        Menu::ensureOpenNewTabColumn();
        $query = Menu::with('children')->whereNull('parent_id')->ordered();

        if (request()->is('admin') || request()->is('admin/*')) {
            return Menu::query()
                ->whereNull('parent_id')
                ->ordered()
                ->get(['id', 'name', 'link', 'parent_id', 'menu_order', 'menu_group', 'is_active']);
        }

        $groups = $this->publicMenuGroups($settings);
        if ($groups !== []) {
            $query->whereIn('menu_group', $groups);
        }

        return $query->get();
    }

    /**
     * @return list<string>
     */
    private function publicMenuGroups(?SiteSettings $settings): array
    {
        $root = strtolower((string) (explode('/', trim(request()->path(), '/'))[0] ?? ''));
        $groups = [];

        if (in_array($root, ['journal', 'academic-journal'], true)) {
            $groups[] = 'journal';
        } elseif ($root === 'events') {
            $groups[] = 'events';
        } elseif ($root === 'consulting') {
            $groups[] = 'consulting';
        } else {
            if ($settings && filled($settings->header_menu)) {
                $groups[] = (string) $settings->header_menu;
            }
            try {
                foreach (Widget::query()->pluck('menu') as $menuGroup) {
                    if (filled($menuGroup)) {
                        $groups[] = (string) $menuGroup;
                    }
                }
            } catch (\Throwable $e) {
                // Footer widgets are optional.
            }
        }

        if (in_array($root, ['journal', 'academic-journal', 'events', 'consulting'], true)
            && class_exists(\App\Models\SitePathBranding::class)
        ) {
            try {
                $brand = \App\Models\SitePathBranding::query()
                    ->where('path_prefix', $root === 'academic-journal' ? 'journal' : $root)
                    ->first();
                if ($brand && method_exists($brand, 'footerWidgets')) {
                    foreach ($brand->footerWidgets() as $widget) {
                        if (filled($widget['menu'] ?? null)) {
                            $groups[] = (string) $widget['menu'];
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Path branding is optional on a partial schema.
            }
        }

        return array_values(array_unique(array_filter($groups)));
    }
}
