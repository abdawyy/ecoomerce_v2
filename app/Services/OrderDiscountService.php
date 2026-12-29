<?php

namespace App\Services;

use App\Models\discountCodes;
use App\Models\Voucher;
use App\Support\AmountFormat;

class OrderDiscountService
{
    public function __construct(protected ShippingService $shipping)
    {
    }

    /**
     * @return array{type: ?string, amount: float, percent: float, voucher: ?Voucher, promo: ?discountCodes, merchandise: float, promoOverridden: bool, notice: ?string}
     */
    public function resolve(float $subtotal, ?discountCodes $promo = null, ?Voucher $codedVoucher = null): array
    {
        $subtotal = $this->shipping->money($subtotal);
        $percent = (float) ($promo->discount_percentage ?? 0);
        $promoAmount = $this->shipping->money($subtotal * ($percent / 100));

        $notice = null;
        $voucher = $this->bestVoucher($subtotal);

        if ($codedVoucher && $subtotal > 0) {
            if (! $codedVoucher->meetsMinimum($subtotal)) {
                $notice = __('vouchers.below_minimum', ['amount' => AmountFormat::display($codedVoucher->min_order_amount)]);
            } elseif ($voucher && (float) $voucher->amount > (float) $codedVoucher->amount) {
                $notice = __('vouchers.code_overridden');
            } else {
                $voucher = $codedVoucher;
            }
        }

        $voucherAmount = $voucher ? $this->shipping->money(min((float) $voucher->amount, $subtotal)) : 0.0;

        if ($voucher && $voucherAmount > 0 && $voucherAmount >= $promoAmount) {
            return [
                'type' => 'voucher',
                'amount' => $voucherAmount,
                'percent' => 0.0,
                'voucher' => $voucher,
                'promo' => null,
                'merchandise' => $this->shipping->money($subtotal - $voucherAmount),
                'promoOverridden' => $promo !== null,
                'notice' => $promo !== null ? __('vouchers.promo_overridden') : $notice,
            ];
        }

        return [
            'type' => $promo ? 'promo' : null,
            'amount' => $promoAmount,
            'percent' => $percent,
            'voucher' => null,
            'promo' => $promo,
            'merchandise' => $this->shipping->money($subtotal - $promoAmount),
            'promoOverridden' => false,
            'notice' => $notice,
        ];
    }

    public function resolveCode(float $subtotal, mixed $code): array
    {
        $code = is_string($code) ? trim($code) : '';
        if ($code === '') {
            return $this->resolve($subtotal);
        }

        $promo = discountCodes::findUsable($code);

        return $this->resolve($subtotal, $promo, $promo ? null : Voucher::findUsableCode($code));
    }

    public function bestVoucher(float $subtotal): ?Voucher
    {
        if ($subtotal <= 0 || ! Voucher::ready()) {
            return null;
        }

        return Voucher::query()
            ->usable()
            ->when(Voucher::supportsCodes(), fn ($query) => $query->whereNull('code'))
            ->where(fn ($query) => $query->whereNull('min_order_amount')->orWhere('min_order_amount', '<=', $subtotal))
            ->orderByDesc('amount')
            ->orderBy('id')
            ->first();
    }

    public function orderColumns(array $discount): array
    {
        if ($discount['type'] !== 'voucher') {
            return [];
        }

        return [
            'voucher_id' => $discount['voucher']->id,
            'voucher_name' => $discount['voucher']->name,
            'voucher_discount' => $discount['amount'],
        ];
    }
}
