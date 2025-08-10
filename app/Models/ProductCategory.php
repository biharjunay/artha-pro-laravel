<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @mixin Builder
 */
class ProductCategory extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'product_categories';
    protected $guarded = ['id'];

    protected static function boot(): void
    {
        parent::boot();

        static::creating((function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        }));
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
