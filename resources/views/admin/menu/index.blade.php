@extends('admin.layout.app')

@section('title', 'Menu Management')

@section('content')
    <!-- menu-edit-v8 -->
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>Menu List</h5>
                    <div class="ibox-tools">
                        <button class="btn btn-primary btn-xs" data-toggle="modal" data-target="#addMenuModal">Add New
                            Menus</button>
                    </div>
                </div>

                <div class="ibox-content">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @php
                        $submenuCount = $menus->filter(function ($m) { return $m->parent_id; })->count();
                        $childCounts = $menus->filter(function ($m) { return $m->parent_id; })->groupBy('parent_id')->map->count();
                    @endphp
                    <p class="text-muted">Open one menu at a time. School menus are grouped together, then Journal, Events, and Consulting.</p>
                    <div style="margin-bottom:14px;">
                        <div style="margin-bottom:8px;">
                            <strong style="display:inline-block; min-width:92px;">School</strong>
                            @forelse ($schoolGroups as $menuGroupRow)
                                @php $groupName = (string) $menuGroupRow->menu_group; @endphp
                                <a href="{{ route('menu.index', ['group' => $groupName, 'section' => 'school']) }}"
                                    class="btn btn-sm {{ strcasecmp((string) $group, $groupName) === 0 ? 'btn-primary' : 'btn-default' }}"
                                    style="margin:0 6px 6px 0;">
                                    {{ ucfirst($groupName) }} ({{ (int) $menuGroupRow->item_count }})
                                </a>
                            @empty
                                <span class="text-muted">No school menus yet.</span>
                            @endforelse
                        </div>
                        <div>
                            <strong style="display:inline-block; min-width:92px;">Other sites</strong>
                            @foreach ($siteGroups as $menuGroupRow)
                                @php
                                    $groupName = (string) $menuGroupRow->menu_group;
                                    $groupKey = strtolower($groupName);
                                    $groupLabel = match (true) {
                                        in_array($groupKey, ['journal', 'academic-journal'], true) => 'Journal',
                                        $groupKey === 'events' => 'Events',
                                        $groupKey === 'consulting' => 'Consulting',
                                        str_starts_with($groupKey, 'events') => 'Events · ' . ucfirst(trim(substr($groupName, 6), " -")),
                                        str_starts_with($groupKey, 'journal') => 'Journal · ' . ucfirst(trim(substr($groupName, 7), " -")),
                                        str_starts_with($groupKey, 'consulting') => 'Consulting · ' . ucfirst(trim(substr($groupName, 10), " -")),
                                        default => ucfirst($groupName),
                                    };
                                @endphp
                                <a href="{{ route('menu.index', ['group' => $groupName]) }}"
                                    class="btn btn-sm {{ strcasecmp((string) $group, $groupName) === 0 ? 'btn-primary' : 'btn-default' }}"
                                    style="margin:0 6px 6px 0;">
                                    {{ $groupLabel }} ({{ (int) $menuGroupRow->item_count }})
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @if ($group === '')
                        <p>Choose a School menu, or Journal, Events, or Consulting.</p>
                    @else
                    <p class="text-muted">{{ $menus->count() }} items ({{ $submenuCount }} submenu{{ $submenuCount === 1 ? '' : 's' }}) in <strong>{{ $group }}</strong>.</p>
                    <form method="GET" action="{{ route('menu.index') }}" class="form-inline" style="margin-bottom:12px;">
                        <input type="hidden" name="group" value="{{ $group }}">
                        <div class="form-group" style="margin-right:8px; min-width:280px;">
                            <input type="search" name="q" id="lms-menu-filter" class="form-control" value="{{ $q }}" placeholder="Search name, parent, or link" style="width:100%;">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Show</button>
                        @if ($q !== '')
                            <a href="{{ route('menu.index', ['group' => $group]) }}" class="btn btn-default btn-sm" style="margin-left:6px;">Clear</a>
                        @endif
                    </form>
                    <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover" id="lms-menu-list">
                        <thead>
                            <tr>
                                <th>Menu Group</th>
                                <th>Menu Name</th>
                                <th>Link</th>
                                <th>Order</th>
                                <th>Parent Menu</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($menus as $menu)
                                <tr class="{{ $menu->parent_id ? 'lms-menu-child' : 'lms-menu-parent' }}">
                                    <td>{{ ucfirst($menu->menu_group) }}</td>
                                    <td>
                                        @if($menu->parent_id)
                                            <span style="display:inline-block;padding-left:18px;">↳ {{ $menu->name }}</span>
                                            <span class="label label-default">Submenu of {{ optional($menu->parent)->name ?: 'parent' }}</span>
                                        @else
                                            <strong>{{ $menu->name }}</strong>
                                            @if($childCounts->get($menu->id))
                                                <span class="label label-primary">{{ $childCounts->get($menu->id) }} submenus</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td style="word-break:break-all; max-width:420px;">{{ $menu->link }}</td>
                                    <td>{{ $menu->menu_order }}</td>
                                    <td>{{ $menu->parent ? $menu->parent->name : 'None' }}</td>
                                    <td>
                                        <button type="button" class="btn btn-info btn-sm js-open-menu-edit"
                                            data-id="{{ $menu->id }}"
                                            data-group="{{ $menu->menu_group }}"
                                            data-name="{{ $menu->name }}"
                                            data-link="{{ $menu->link }}"
                                            data-parent="{{ $menu->parent_id }}"
                                            data-order="{{ $menu->menu_order }}"
                                            data-newtab="{{ !empty($menu->open_new_tab) ? '1' : '0' }}"
                                            data-action="{{ route('menu.update', $menu->id) }}">Edit</button>
                                        <form id="delete-form-{{ $menu->id }}" action="{{ route('menu.destroy', $menu->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn-danger btn btn-xs" onclick="confirmDelete({{ $menu->id }})">
                                                <i class="fa fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">No menu items yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @php
        $uniqueMenuGroups = $menuGroups;
        $parentMenus = $allMenus;
    @endphp
    <div class="modal fade" id="editMenuModal" tabindex="-1" role="dialog" aria-labelledby="editMenuModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="editMenuForm" action="#" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="editMenuModalLabel">Edit Menu</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_menu_group">Menu Group</label>
                            <select name="menu_group" id="edit_menu_group" class="form-control">
                                @foreach ($uniqueMenuGroups as $group)
                                    <option value="{{ $group }}">{{ ucfirst($group) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <p class="text-muted">Change the name or URL, then click <strong>Update Menu</strong>.</p>
                        <div class="form-group">
                            <label for="edit_custom_name">Menu Name</label>
                            <input type="text" name="custom_name" id="edit_custom_name" class="form-control" value="">
                        </div>
                        <div class="form-group">
                            <label for="edit_custom_url">URL</label>
                            <input type="text" name="custom_url" id="edit_custom_url" class="form-control" value="">
                        </div>
                        <div class="form-group">
                            <label for="edit_page_search">Or pick an existing page</label>
                            <input type="search" class="form-control js-menu-page-search" id="edit_page_search"
                                data-name="#edit_custom_name" data-url="#edit_custom_url" data-results="#edit_page_results"
                                placeholder="Type at least 2 letters (e.g. Contact)" autocomplete="off">
                            <div id="edit_page_results" class="list-group js-menu-page-results" style="max-height:180px; overflow:auto; margin-top:6px;"></div>
                        </div>

                        <div class="form-group">
                            <label for="edit_parent_id">Parent Menu (Optional)</label>
                            <select name="parent_id" id="edit_parent_id" class="form-control">
                                <option value="">None (Will act as its own parent)</option>
                                @foreach ($parentMenus as $parent)
                                    <option value="{{ $parent->id }}">
                                        {{ $parent->parent_id ? (optional($parent->parent)->name . ' → ' . $parent->name) : $parent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_menu_order">Menu Order</label>
                            <input type="number" name="menu_order" id="edit_menu_order" class="form-control" value="">
                        </div>
                        <div class="form-group">
                            <label class="checkbox-inline" style="padding-left:0;">
                                <input type="checkbox" name="open_new_tab" id="edit_open_new_tab" value="1"> Open in new tab
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Menu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Menu Modal -->
    <div class="modal fade" id="addMenuModal" tabindex="-1" role="dialog" aria-labelledby="addMenuModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('menu.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addMenuModalLabel">Add New Menus</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <!-- Menu Group Section -->
                        <div class="form-group text-center">
                            <button type="button" class="btn btn-success btn-sm group-toggle"
                                data-target="#existingGroup">Use Existing Group</button>
                            <button type="button" class="btn btn-info btn-sm group-toggle" data-target="#newGroup">Create
                                New Group</button>
                        </div>

                        <!-- Existing Menu Group Section -->
                        <div id="existingGroup" class="group-section">
                            <div class="form-group">
                                <label for="menu_group_select">Select Existing Group</label>
                                <select id="menu_group_select" class="form-control">
                                    <option value="">Select a Menu Group</option>
                                    @foreach ($menuGroups as $menuGroupOption)
                                        <option value="{{ $menuGroupOption }}" {{ strcasecmp((string) $group, (string) $menuGroupOption) === 0 ? 'selected' : '' }}>{{ ucfirst($menuGroupOption) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- New Menu Group Section (Hidden by Default) -->
                        <div id="newGroup" class="group-section hidden">
                            <div class="form-group">
                                <label for="menu_group">New Menu Group</label>
                                <input type="text" name="menu_group" id="menu_group" class="form-control"
                                    value="{{ $group }}" placeholder="Enter new menu group">
                            </div>
                        </div>


                        <!-- Buttons to toggle sections -->
                        <div class="text-center mb-3">
                            <button type="button" class="btn btn-success btn-sm js-show-section" data-section="#existingPages">Add Existing Page</button>
                            <button type="button" class="btn btn-info btn-sm js-show-section" data-section="#customMenu">Add Custom Menu</button>
                        </div>

                        <!-- Existing Pages Section -->
                        <div id="existingPages" class="menu-section hidden">
                            <h6>Add Menus from Existing Pages</h6>
                            <div class="form-group">
                                <label for="pages">Select Page</label>
                                <input type="search" class="form-control js-menu-page-search" id="pages"
                                    data-name="#page_name" data-url="#selected_page_link" data-id="#selected_page_id" data-results="#add_page_results"
                                    placeholder="Type at least 2 letters (e.g. Verify Certificate)" autocomplete="off">
                                <div id="add_page_results" class="list-group js-menu-page-results" style="max-height:180px; overflow:auto; margin-top:6px;"></div>
                                <p class="help-block">Type a page name or URL, then click the page.</p>
                                <input type="hidden" name="page_id" id="selected_page_id" value="">
                                <input type="hidden" name="page_link" id="selected_page_link" value="">
                            </div>


                            <div class="form-group">
                                <label for="page_name">Page Name</label>
                                <input type="text" class="form-control" name="page_name" id="page_name"
                                    placeholder="Page name will appear here">
                            </div>
                        </div>

                        <!-- Custom Menu Section -->
                        <div id="customMenu" class="menu-section hidden">
                            <h6>Add Custom Menu</h6>
                            <div class="form-group">
                                <label for="custom_name">Custom Menu Name</label>
                                <input type="text" name="custom_name" id="custom_name" class="form-control"
                                    placeholder="Enter custom menu name">
                            </div>
                            <div class="form-group">
                                <label for="custom_url">Custom URL</label>
                                <input type="text" name="custom_url" id="custom_url" class="form-control"
                                    placeholder="Enter custom URL">
                            </div>
                        </div>

                        <!-- Parent Menu Selection -->
                        <div class="form-group">
                            <label for="parent_id">Parent Menu (Optional)</label>
                            <select name="parent_id" id="parent_id" class="form-control">
                                <option value="">None (Will act as its own parent)</option>
                                @foreach ($parentMenus as $menu)
                                    <option value="{{ $menu->id }}">
                                        {{ ucfirst($menu->menu_group) }} — {{ $menu->parent_id ? (optional($menu->parent)->name . ' → ' . $menu->name) : $menu->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>


                        <div class="form-group">
                            <label for="menu_order">Menu Order</label>
                            <input type="number" name="menu_order" id="menu_order" class="form-control"
                                placeholder="Enter menu order">
                        </div>
                        <div class="form-group">
                            <label class="checkbox-inline" style="padding-left:0;">
                                <input type="checkbox" name="open_new_tab" id="open_new_tab" value="1"> Open in new tab
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Menu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('style')
<style>
#lms-menu-list td { vertical-align: middle; }
.js-menu-page-results .list-group-item { cursor: pointer; }
</style>
@endpush
@push('script')
<script>
    function confirmDelete(id) {
        var submitDelete = function () {
            var form = document.getElementById('delete-form-' + id);
            if (form) form.submit();
        };
        if (window.swal) {
            swal({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }, function (isConfirm) {
                if (isConfirm) submitDelete();
            });
            return;
        }
        if (window.confirm('Delete this menu item?')) submitDelete();
    }

    document.addEventListener('DOMContentLoaded', function () {
        var searchUrl = @json(route('menu.page-search'));
        var filter = document.getElementById('lms-menu-filter');
        var table = document.getElementById('lms-menu-list');
        var groupSelect = document.getElementById('lms-menu-group');

        function applyClientFilter() {
            if (!filter || !table) return;
            var q = (filter.value || '').toLowerCase();
            table.querySelectorAll('tbody tr').forEach(function (row) {
                row.style.display = !q || (row.textContent || '').toLowerCase().indexOf(q) !== -1 ? '' : 'none';
            });
        }
        if (filter) filter.addEventListener('input', applyClientFilter);
        if (groupSelect) {
            groupSelect.addEventListener('change', function () {
                groupSelect.form.submit();
            });
        }

        function openEdit(button) {
            var menuId = String(button.getAttribute('data-id') || '');
            var form = document.getElementById('editMenuForm');
            var modal = document.getElementById('editMenuModal');
            if (!form || !modal) return;
            form.setAttribute('action', button.getAttribute('data-action') || '#');
            var group = document.getElementById('edit_menu_group');
            var name = document.getElementById('edit_custom_name');
            var url = document.getElementById('edit_custom_url');
            var order = document.getElementById('edit_menu_order');
            var parent = document.getElementById('edit_parent_id');
            var pageSearch = document.getElementById('edit_page_search');
            var pageResults = document.getElementById('edit_page_results');
            if (group) group.value = button.getAttribute('data-group') || '';
            if (name) name.value = button.getAttribute('data-name') || '';
            if (url) url.value = button.getAttribute('data-link') || '';
            if (order) order.value = button.getAttribute('data-order') || '';
            var newTab = document.getElementById('edit_open_new_tab');
            if (newTab) newTab.checked = button.getAttribute('data-newtab') === '1';
            if (parent) {
                Array.prototype.forEach.call(parent.options, function (opt) {
                    opt.disabled = false;
                    opt.hidden = false;
                });
                if (menuId) {
                    var selfOpt = parent.querySelector('option[value="' + menuId + '"]');
                    if (selfOpt) {
                        selfOpt.disabled = true;
                        selfOpt.hidden = true;
                    }
                }
                parent.value = button.getAttribute('data-parent') || '';
            }
            if (pageSearch) pageSearch.value = '';
            if (pageResults) pageResults.innerHTML = '';
            if (window.jQuery && jQuery.fn.modal) {
                jQuery(modal).modal('show');
            } else {
                modal.classList.add('in');
                modal.style.display = 'block';
                modal.setAttribute('aria-hidden', 'false');
            }
        }

        document.addEventListener('click', function (e) {
            var button = e.target && e.target.closest ? e.target.closest('.js-open-menu-edit') : null;
            if (!button) return;
            e.preventDefault();
            openEdit(button);
        });

        var timers = {};
        document.querySelectorAll('.js-menu-page-search').forEach(function (input) {
            input.addEventListener('input', function () {
                var results = document.querySelector(input.getAttribute('data-results'));
                var q = (input.value || '').trim();
                if (!results) return;
                if (q.length < 2) {
                    results.innerHTML = '';
                    return;
                }
                clearTimeout(timers[input.id]);
                timers[input.id] = setTimeout(function () {
                    fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    }).then(function (res) { return res.json(); }).then(function (rows) {
                        results.innerHTML = '';
                        if (!rows || !rows.length) {
                            results.innerHTML = '<div class="list-group-item">No matching pages</div>';
                            return;
                        }
                        rows.forEach(function (row) {
                            var item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'list-group-item';
                            item.textContent = row.name + ' — ' + row.link;
                            item.addEventListener('click', function () {
                                var nameEl = document.querySelector(input.getAttribute('data-name'));
                                var urlEl = document.querySelector(input.getAttribute('data-url'));
                                var idEl = input.getAttribute('data-id') ? document.querySelector(input.getAttribute('data-id')) : null;
                                if (nameEl) nameEl.value = row.name || '';
                                if (urlEl) urlEl.value = input.id === 'pages' ? (row.url || '') : (row.link || '');
                                if (idEl) idEl.value = row.id || '';
                                input.value = row.name || '';
                                results.innerHTML = '';
                            });
                            results.appendChild(item);
                        });
                    }).catch(function () {
                        results.innerHTML = '<div class="list-group-item">Could not search pages</div>';
                    });
                }, 200);
            });
        });

        document.addEventListener('click', function (e) {
            var button = e.target && e.target.closest ? e.target.closest('.js-show-section') : null;
            if (!button) return;
            e.preventDefault();
            var target = document.querySelector(button.getAttribute('data-section'));
            if (target) target.classList.remove('hidden');
        });

        document.querySelectorAll('.group-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelectorAll('.group-section').forEach(function (section) {
                    section.classList.add('hidden');
                });
                var target = document.querySelector(button.getAttribute('data-target'));
                if (target) target.classList.remove('hidden');
            });
        });

        var menuGroupSelect = document.getElementById('menu_group_select');
        var menuGroupInput = document.getElementById('menu_group');
        if (menuGroupSelect && menuGroupInput) {
            menuGroupSelect.addEventListener('change', function () {
                menuGroupInput.value = this.value || '';
            });
        }
    });
</script>
@endpush
