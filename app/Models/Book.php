<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;

class Book extends Model
{
    /** @use HasFactory<Factory> */
    use HasFactory;

    public const STATUSES = ['tersedia', 'tidak_tersedia'];

    protected $fillable = [
        'title',
        'author',
        'publisher',
        'category_id',
        'published_year',
        'status',
        'stock',
        'gambar',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('category');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<Loan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /** @return HasMany<BookItem, $this> */
    public function bookItems(): HasMany
    {
        return $this->hasMany(BookItem::class);
    }
}
