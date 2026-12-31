<?php

namespace App\Models;

use App\Enums\CategoryType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'household_id', 'name', 'type', 'icon', 'color', 'is_quick'];

    protected function casts(): array
    {
        return ['type' => CategoryType::class, 'is_quick' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budget(): HasOne
    {
        return $this->hasOne(CategoryBudget::class);
    }

    public function isFamily(): bool
    {
        return $this->household_id !== null;
    }
}
