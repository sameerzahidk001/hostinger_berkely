<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventGallerySection extends Model
{
    protected $table = 'event_gallery_sections';

    public const TYPES = [
        'media' => 'Picture / video items',
        'photos' => 'Pictures gallery',
    ];

    public const STYLES = [
        'grid' => 'Grid, 4 in a row',
        'strip' => 'Strip, one row of pictures',
        'featured' => 'Featured, large first picture',
    ];

    protected $fillable = [
        'event_id', 'heading', 'section_type', 'display_style', 'sort_order', 'is_public',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_public' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_gallery_sections')) {
                Schema::create('event_gallery_sections', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->string('heading', 180);
                    $table->string('section_type', 20)->default('media');
                    $table->string('display_style', 20)->default('grid');
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->boolean('is_public')->default(true);
                    $table->timestamps();
                });
            }

            return Schema::hasTable('event_gallery_sections');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_gallery_sections');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function items()
    {
        return $this->hasMany(EventGalleryItem::class, 'section_id')->orderBy('sort_order')->orderBy('id');
    }

    public function publicItems()
    {
        return $this->items()->where('is_public', true);
    }

    public function isPhotos(): bool
    {
        return $this->section_type === 'photos';
    }

    public function styleKey(): string
    {
        $style = (string) ($this->display_style ?: 'grid');

        return array_key_exists($style, self::STYLES) ? $style : 'grid';
    }
}
