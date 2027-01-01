<?php

namespace App\Actions\Bill;

use App\Actions\Transaction\SaveTransaction;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayBill
{
    public function __construct(private SaveTransaction $save) {}

    /**
     * Record the payment as an expense (bill's scope and category, paid from the payer's own account),
     * then move the bill to its next due date, or deactivate it when it was the last one.
     */
    public function handle(User $user, Bill $bill, int $amount, string $date, ?int $accountId): BillPayment
    {
        if (! $bill->canBeManagedBy($user) || ! $bill->active) {
            throw ValidationException::withMessages(['bill' => 'This bill cannot be paid.']);
        }

        return DB::transaction(function () use ($user, $bill, $amount, $date, $accountId) {
            $transaction = $this->save->handle($user, [
                'type' => 'expense', 'scope' => $bill->isFamily() ? 'family' : 'personal', 'amount' => $amount, 'date' => $date,
                'account_id' => $accountId, 'category_id' => $bill->category_id, 'description' => $bill->name,
            ]);

            $payment = BillPayment::create([
                'bill_id' => $bill->id, 'transaction_id' => $transaction->id,
                'due_on' => $bill->next_due_on, 'paid_by' => $user->id,
            ]);

            $next = Bill::nextAfter($bill->next_due_on, $bill->frequency, $bill->due_day);
            if (! $next || ($bill->end_date && $next->gt($bill->end_date))) {
                $bill->update(['active' => false]);
            } else {
                $bill->update(['next_due_on' => $next]);
            }

            return $payment;
        });
    }
}
