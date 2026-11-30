<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventGalleryItem extends Model
{
    protected $table = 'event_gallery_items';

    protected $fillable = [
        'event_id', 'media_type', 'title', 'caption',
        'source_url', 'workdrive_file_id', 'thumbnail_url',
        'sort_order', 'is_public',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_public' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_gallery_items')) {
                return true;
            }
            Schema::create('event_gallery_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->string('media_type', 20)->default('image'); // image|video
                $table->string('title', 180)->nullable();
                $table->text('caption')->nullable();
                $table->string('source_url', 500); // WorkDrive share URL or media URL
                $table->string('workdrive_file_id', 120)->nullable();
                $table->string('thumbnail_url', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_public')->default(true);
                $table->timestamps();
            });

            return Schema::hasTable('event_gallery_items');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_gallery_items');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }
}
