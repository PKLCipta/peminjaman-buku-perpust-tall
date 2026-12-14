<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookItem extends Model
{
    /** @use HasFactory<Factory> */
    use HasFactory;

    public const STATUSES = [
        'tersedia',
        'dipinjam',
    ];

    public const CONDITIONS = [
        'baru',
        'baik',
        'rusak_ringan',
        'rusak_berat',
    ];

    public const BORROWABLE_CONDITIONS = [
        'baru',
        'baik',
    ];

    /**
     * Scope untuk item yang layak dipinjam.
     *
     * @param  Builder<BookItem>  $query
     * @return Builder<BookItem>
     */
    public function scopeBorrowable(Builder $query): Builder
    {
        return $query
            ->where('status', 'tersedia')
            ->whereIn('condition', self::BORROWABLE_CONDITIONS);
    }

    protected $fillable = [
        'book_id',
        'purchase_batch_id',
        'barcode',
        'condition',
        'status',
        'location',
    ];

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** @return BelongsTo<PurchaseBatch, $this> */
    public function purchaseBatch(): BelongsTo
    {
        return $this->belongsTo(PurchaseBatch::class);
    }

    /** @return HasMany<Loan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
