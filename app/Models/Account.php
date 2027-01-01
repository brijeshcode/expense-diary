<?php

namespace App\Models;

use App\Enums\AccountType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'type', 'opening_balance', 'icon', 'color', 'archived'];

    protected function casts(): array
    {
        return ['type' => AccountType::class, 'opening_balance' => 'integer', 'archived' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Opening + income - expense - transfers out + transfers in, in paise. Family expenses count: the payer's account pays. */
    public function balance(): int
    {
        $row = Transaction::query()
            ->where(fn ($q) => $q->where('account_id', $this->id)->orWhere('to_account_id', $this->id))
            ->selectRaw("
                coalesce(sum(case when account_id = ? and type = 'income' then amount else 0 end), 0) as income,
                coalesce(sum(case when account_id = ? and type = 'expense' then amount else 0 end), 0) as expense,
                coalesce(sum(case when account_id = ? and type = 'transfer' then amount else 0 end), 0) as transfer_out,
                coalesce(sum(case when to_account_id = ? and type = 'transfer' then amount else 0 end), 0) as transfer_in
            ", [$this->id, $this->id, $this->id, $this->id])
            ->first();

        return $this->opening_balance + (int) $row->income - (int) $row->expense - (int) $row->transfer_out + (int) $row->transfer_in;
    }
}
