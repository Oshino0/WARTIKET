<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use SoftDeletes, GeneratesSlug;

    protected $fillable = ['eo_id', 'name', 'slug', 'description', 'image', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Categories an EO may pick from: platform-wide ones plus its own. */
    public function scopeForEo($query, ?int $eoId)
    {
        return $query->where(fn ($q) => $q->whereNull('categories.eo_id')->when($eoId, fn ($q2) => $q2->orWhere('categories.eo_id', $eoId)));
    }

    public function scopeOwnedBy($query, ?int $eoId)
    {
        // A null id must match nothing, never "everything" - fail closed.
        return $eoId ? $query->where($query->getModel()->getTable().'.eo_id', $eoId) : $query->whereRaw('1 = 0');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image ? Storage::disk('public')->url($this->image) : null);
    }
}
