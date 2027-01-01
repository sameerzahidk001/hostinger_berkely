<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Page;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // Show the list of menu items
    public function index(Request $request)
    {
        $group = trim((string) $request->query('group', ''));
        $section = trim((string) $request->query('section', ''));
        $q = trim((string) $request->query('q', ''));
        $menuGroups = Menu::query()
            ->whereNotNull('menu_group')
            ->where('menu_group', '!=', '')
            ->selectRaw('menu_group, COUNT(*) as item_count')
            ->groupBy('menu_group')
            ->orderBy('menu_group')
            ->get();
        Menu::ensureOpenNewTabColumn();
        $pathGroups = ['journal', 'academic-journal', 'events', 'consulting'];
        $isPathGroup = function ($name) use ($pathGroups) {
            $groupName = strtolower(trim((string) $name));
            if (in_array($groupName, $pathGroups, true)) {
                return true;
            }
            foreach (['journal', 'events', 'consulting'] as $prefix) {
                if (str_starts_with($groupName, $prefix . '-') || str_starts_with($groupName, $prefix . ' ')) {
                    return true;
                }
            }

            return false;
        };
        $schoolGroups = $menuGroups->filter(function ($row) use ($isPathGroup) {
            return ! $isPathGroup($row->menu_group);
        })->values();
        $siteGroups = $menuGroups->filter(function ($row) use ($isPathGroup) {
            return $isPathGroup($row->menu_group);
        })->values();
        if ($section === '' && $group !== '' && ! $isPathGroup($group)) {
            $section = 'school';
        }

        $menus = collect();
        if ($group !== '') {
            $all = Menu::with('parent')
                ->where('menu_group', $group)
                ->ordered()
                ->get();
            $byParent = $all->groupBy(function ($item) {
                return $item->parent_id ? (string) $item->parent_id : '0';
            });
            foreach ($all->whereNull('parent_id') as $root) {
                $menus->push($root);
                foreach ($byParent->get((string) $root->id, collect()) as $child) {
                    $menus->push($child);
                }
            }
            foreach ($all as $item) {
                if (! $menus->contains('id', $item->id)) {
                    $menus->push($item);
                }
            }
            if ($q !== '') {
                $needle = mb_strtolower($q);
                $menus = $menus->filter(function ($menu) use ($needle) {
                    $haystack = mb_strtolower(trim(
                        ($menu->menu_group ?? '') . ' ' .
                        ($menu->name ?? '') . ' ' .
                        ($menu->link ?? '') . ' ' .
                        (optional($menu->parent)->name ?? '')
                    ));

                    return mb_strpos($haystack, $needle) !== false;
                })->values();
            }
        }

        return view('admin.menu.index', [
            'menus' => $menus,
            'allMenus' => $menus,
            'menuGroups' => $menuGroups->pluck('menu_group')->values(),
            'menuGroupCounts' => $menuGroups,
            'schoolGroups' => $schoolGroups,
            'siteGroups' => $siteGroups,
            'group' => $group,
            'section' => $section,
            'q' => $q,
        ]);
    }

    public function searchPages(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        try {
            Page::ensureVerifyCertificatePage();
            Page::ensureEventsVerifyCertificatePage();
            $pages = Page::query()
                ->with('parent')
                ->where(function ($query) use ($q) {
                    $query->where('page_name', 'like', '%' . $q . '%')
                        ->orWhere('url', 'like', '%' . $q . '%');
                })
                ->orderBy('page_name')
                ->orderBy('id')
                ->limit(20)
                ->get(['id', 'page_name', 'url', 'parent_id']);
        } catch (\Throwable $e) {
            return response()->json([]);
        }

        return response()->json($pages->map(function (Page $page) {
            $path = ltrim((string) ($page->full_url ?: $page->url), '/');

            return [
                'id' => $page->id,
                'name' => $page->page_name ?: ('Page #' . $page->id),
                'url' => $path,
                'link' => url('/' . $path),
            ];
        })->values());
    }

    // Show the form to create a new menu item
    public function create()
    {
        return view('admin.menu.create');
    }

    public function store(Request $request)
{
    $request->validate([
        'menu_group' => 'required|string|max:255',
        'page_id' => 'nullable|exists:pages,id',
        'custom_name' => 'nullable|string|max:255',
        'custom_url' => 'nullable|string|max:2048',
        'menu_order' => 'nullable|integer',
        'parent_id' => 'nullable|exists:menus,id',
        'open_new_tab' => 'nullable|boolean',
    ]);
    Menu::ensureOpenNewTabColumn();
    $parentId = $request->filled('parent_id') ? $request->input('parent_id') : null;
    // Determine if it's a custom menu or an existing page
    if ($request->filled('custom_name')) {
        $name = $request->input('custom_name');
        $link = $request->input('custom_url') ?: '#';
    } elseif ($request->filled('page_id')) {
        $page = Page::find($request->input('page_id'));
        $name = $request->input('page_name') ?: optional($page)->page_name;
        $link = $request->input('page_link')
            ? url('/' . ltrim($request->input('page_link'), '/'))
            : url('/' . ltrim((string) optional($page)->url, '/'));
    } else {
        return redirect()->back()->withInput()->withErrors(['custom_name' => 'Select a page or enter a custom menu name.']);
    }

    $existingMenu = Menu::where('menu_group', $request->menu_group)
                        ->where('name', $name)
                        ->where(function ($q) use ($parentId) {
                            if ($parentId) {
                                $q->where('parent_id', $parentId);
                            } else {
                                $q->whereNull('parent_id');
                            }
                        })
                        ->first();

    if ($existingMenu) {
        return redirect()->back()->withInput()->withErrors(['custom_name' => 'This menu already exists in the selected group.']);
    }

    $menu = new Menu([
        'menu_group' => $request->menu_group,
        'name' => $name,
        'link' => $link,
        'menu_order' => $request->menu_order,
        'is_active' => true,
        'parent_id' => $parentId,
    ]);
    if (\Illuminate\Support\Facades\Schema::hasColumn('menus', 'open_new_tab')) {
        $menu->open_new_tab = $request->boolean('open_new_tab');
    }

    $menu->save();

    return redirect()->route('menu.index', ['group' => $menu->menu_group])->with('success', 'Menu added successfully.');
}

public function update(Request $request, Menu $menu)
{
    $request->validate([
        'menu_group' => 'required|string|max:255',
        'page_id' => 'nullable|exists:pages,id',
        'custom_name' => 'nullable|string|max:255',
        'custom_url' => 'nullable|string|max:2048',
        'menu_order' => 'nullable|integer',
        'parent_id' => 'nullable|exists:menus,id',
        'is_active' => 'nullable|boolean',
        'open_new_tab' => 'nullable|boolean',
    ]);
    Menu::ensureOpenNewTabColumn();

    if ($request->filled('custom_name')) {
        $menu->name = trim((string) $request->input('custom_name'));
    }
    if ($request->filled('custom_url')) {
        $menu->link = trim((string) $request->input('custom_url'));
    } elseif ($request->filled('page_id')) {
        $page = Page::find($request->input('page_id'));
        if (! $request->filled('custom_name')) {
            $menu->name = $request->input('page_name') ?: optional($page)->page_name ?: $menu->name;
        }
        $pageLink = $request->input('page_link') ?: optional($page)->url;
        if ($pageLink) {
            $menu->link = url('/' . ltrim($pageLink, '/'));
        }
    }

    $menu->menu_group = $request->input('menu_group');
    $menu->menu_order = $request->input('menu_order');
    $menu->is_active = $request->input('is_active', true);
    $menu->parent_id = $request->filled('parent_id') ? $request->input('parent_id') : null;
    if (\Illuminate\Support\Facades\Schema::hasColumn('menus', 'open_new_tab')) {
        $menu->open_new_tab = $request->boolean('open_new_tab');
    }

    $menu->save();

    return redirect()->route('menu.index', ['group' => $menu->menu_group])->with('success', 'Menu item updated successfully.');
}

    // Show the form to edit an existing menu item
    public function edit(Menu $menu)
    {
        return view('admin.menu.edit', compact('menu'));
    }


    // Delete the menu item
    public function destroy(Menu $menu)
    {
        $group = $menu->menu_group;
        $menu->delete();

        return redirect()->route('menu.index', array_filter(['group' => $group]))->with('success', 'Menu item deleted successfully');
    }
    public function activateGroup(Request $request, $menuGroup)
    {
        dd($request->all());
        // Deactivate all menu groups
        Menu::where('menu_group', '!=', $menuGroup)->update(['is_active' => 0]);
    
        // Activate or deactivate the selected menu group based on the request input
        Menu::where('menu_group', $menuGroup)->update(['is_active' => $request->input('is_active')]);
    
        return redirect()->route('menu.index')->with('success', 'Menu group status updated successfully.');
    }
}