<?php

namespace App\Support;

use App\Enums\PaymentType;
use App\Models\Strand;
use Illuminate\Support\Collection;

/**
 * The one place that works out what a grade level costs for the year and how it can be paid.
 *
 * Full Payment and Installment are two ways to pay the same total:
 *  - Full Payment: everything at once.
 *  - Installment: the one-time fees first (down payment), then the monthly fees in equal monthly dues.
 *
 * A monthly fee's amount is its whole-year total. Sums are done in centavos so they always add up.
 */
class FeePlan
{
    /** @param Collection<int, \App\Models\TuitionFee> $fees active fees of the grade level */
    public function __construct(public readonly Collection $fees)
    {
    }

    public static function forGradeLevel(?string $gradeLevel): self
    {
        $strand = blank($gradeLevel) ? null : Strand::where('name', $gradeLevel)
            ->orWhere('acronym', $gradeLevel)
            ->first();

        return new self($strand
            ? $strand->tuitionFees()->where('is_active', true)->get()
            : collect());
    }

    /** How many monthly dues a school year has. */
    public static function months(): int
    {
        return max(1, (int) config('school.monthly_installments'));
    }

    public function hasFees(): bool
    {
        return $this->total() > 0;
    }

    public function total(): float
    {
        return $this->sum($this->fees) / 100;
    }

    public function oneTimeFees(): Collection
    {
        return $this->fees->where('is_monthly', false)->values();
    }

    public function monthlyFees(): Collection
    {
        return $this->fees->where('is_monthly', true)->values();
    }

    public function downPayment(): float
    {
        return $this->sum($this->oneTimeFees()) / 100;
    }

    public function monthlyTotal(): float
    {
        return $this->sum($this->monthlyFees()) / 100;
    }

    public function monthlyDue(): float
    {
        return intdiv($this->sum($this->monthlyFees()), self::months()) / 100;
    }

    public function offersInstallment(): bool
    {
        return $this->monthlyTotal() > 0;
    }

    public function balance(float $paid): float
    {
        return max(0, $this->sum($this->fees) - self::centavos($paid)) / 100;
    }

    public function isSettledBy(float $paid): bool
    {
        return $this->balance($paid) <= 0;
    }

    /** Share of the total already paid, 0 to 100. */
    public function paidPercent(float $paid): float
    {
        return $this->hasFees() ? min(100, $paid / $this->total() * 100) : 0;
    }

    /**
     * The down payment and each monthly due, with payments applied to the earliest due first.
     *
     * @return Collection<int, array{label: string, amount: float, balance: float, status: string}>
     */
    public function dues(float $paid = 0): Collection
    {
        $months = self::months();
        $monthlyTotal = $this->sum($this->monthlyFees());
        $monthly = intdiv($monthlyTotal, $months);

        $dues = collect();

        if ($this->sum($this->oneTimeFees()) > 0) {
            $dues->push(['Down payment', $this->sum($this->oneTimeFees())]);
        }

        if ($monthlyTotal > 0) {
            foreach (range(1, $months) as $month) {
                // The last month takes any leftover centavos.
                $amount = $month === $months ? $monthlyTotal - $monthly * ($months - 1) : $monthly;
                $dues->push(["Month {$month} of {$months}", $amount]);
            }
        }

        $remaining = self::centavos($paid);

        return $dues->map(function (array $due) use (&$remaining) {
            [$label, $amount] = $due;
            $applied = min($remaining, $amount);
            $remaining -= $applied;

            return [
                'label' => $label,
                'amount' => (float) ($amount / 100),
                'balance' => (float) (($amount - $applied) / 100),
                'status' => $applied === $amount ? 'paid' : ($applied > 0 ? 'partial' : 'unpaid'),
            ];
        });
    }

    public function nextDue(float $paid = 0): ?array
    {
        return $this->dues($paid)->first(fn(array $due) => $due['balance'] > 0);
    }

    /** What to pay now: the whole balance, or the next due when paying by installment. */
    public function amountDue(PaymentType $type, float $paid = 0): float
    {
        return match ($type) {
            PaymentType::FULL => $this->balance($paid),
            PaymentType::INSTALLMENT => $this->nextDue($paid)['balance'] ?? 0.0,
        };
    }

    private function sum(Collection $fees): int
    {
        return $fees->sum(fn($fee) => self::centavos($fee->amount));
    }

    private static function centavos(float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
