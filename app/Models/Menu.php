<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'link',
        'parent_id',
        'menu_order',
        'is_active',
        'menu_group',
        'open_new_tab',
    ];

    protected $casts = [
        'open_new_tab' => 'boolean',
    ];

    public static function ensureOpenNewTabColumn(): void
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('menus')
                || \Illuminate\Support\Facades\Schema::hasColumn('menus', 'open_new_tab')) {
                return;
            }
            \Illuminate\Support\Facades\Schema::table('menus', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->boolean('open_new_tab')->default(false);
            });
        } catch (\Throwable $e) {
            // Live schema stays usable if the host blocks ALTER.
        }
    }

    public function opensInNewTab(): bool
    {
        return (bool) ($this->open_new_tab ?? false);
    }

    public function scopeOrdered($query)
    {
        return $query->orderByRaw('CAST(menu_order AS UNSIGNED)')->orderBy('name');
    }

    // Get child menus (for multi-level menu)
    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->ordered();
    }

    // Get parent menu
    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }
}
