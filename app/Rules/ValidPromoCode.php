<?php

namespace App\Rules;

use App\Models\discountCodes;
use App\Models\orders;
use App\Models\shoppingCart;
use App\Models\Voucher;
use App\Support\AmountFormat;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class ValidPromoCode implements Rule
{
    protected ?string $failure = null;

    public function passes($attribute, $value)
    {
        $this->failure = null;

        if (empty($value)) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        $promoCode = discountCodes::findUsable($value);

        if (! $promoCode) {
            $voucher = Voucher::findUsableCode($value);
            if (! $voucher) {
                return false;
            }

            if (! $voucher->meetsMinimum((new shoppingCart)->subtotal(Auth::id()))) {
                $this->failure = __('vouchers.below_minimum', ['amount' => AmountFormat::display($voucher->min_order_amount)]);

                return false;
            }

            return true;
        }

        $userId = Auth::id();

        if ($userId) {
            return ! orders::where('user_id', $userId)->exists();
        }

        $email = request()->input('email');
        if ($email) {
            return ! orders::whereHas('guestUser', function ($query) use ($email) {
                $query->where('email', $email);
            })->exists();
        }

        return true;
    }

    public function message()
    {
        return $this->failure ?? __('checkout.invalid_promo');
    }
}
