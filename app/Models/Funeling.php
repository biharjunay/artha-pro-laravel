<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Funeling extends Model
{
    use HasUuids;
    protected $guarded = ['id'];
    public $incrementing = false;
    protected $keyType = 'string';
    protected static function boot(): void
    {
        parent::boot();

        static::creating((function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        }));
    }
}
