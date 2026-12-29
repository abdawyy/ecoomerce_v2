<?php

namespace App\Http\Controllers;

use App\Models\discountCodes;
use App\Models\Voucher;
use App\Support\AmountFormat;
use App\Traits\Apptraits;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    use Apptraits;

    public function list(Request $request)
    {
        if (! Voucher::ready()) {
            return view('admin.vouchers.list', ['ready' => false]);
        }

        $this->rememberAdminListUrl('vouchers');

        $search = is_string($request->input('search')) ? trim($request->input('search')) : '';
        $minAmount = AmountFormat::filter($request->input('min_amount'));
        $maxAmount = AmountFormat::filter($request->input('max_amount'));
        $supportsCodes = Voucher::supportsCodes();

        $data = Voucher::query()
            ->when($search !== '', function ($query) use ($search, $supportsCodes) {
                $query->where(function ($query) use ($search, $supportsCodes) {
                    $query->where('name', 'like', '%'.$search.'%');
                    if ($supportsCodes) {
                        $query->orWhere('code', 'like', '%'.$search.'%');
                    }
                });
            })
            ->when($minAmount !== null, fn ($query) => $query->where('amount', '>=', $minAmount))
            ->when($maxAmount !== null, fn ($query) => $query->where('amount', '<=', $maxAmount))
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['search' => $search, 'min_amount' => $minAmount, 'max_amount' => $maxAmount]);

        $headers = ['ID', 'Name', 'Code', 'Discount Amount', 'Minimum Order', 'Expiry Date', 'Action'];

        $rows = $data->map(function (Voucher $voucher) {
            $expiry = $voucher->expiry_date?->toDateString() ?? __('vouchers.no_expiry');
            if ($voucher->isExpired()) {
                $expiry .= ' ('.__('vouchers.expired').')';
            }

            return [
                'ID' => $voucher->id,
                'Name' => $voucher->name,
                'Code' => $voucher->code ?: __('vouchers.automatic'),
                'Discount Amount' => AmountFormat::display($voucher->amount).' LE',
                'Minimum Order' => $voucher->min_order_amount !== null
                    ? AmountFormat::display($voucher->min_order_amount).' LE'
                    : __('vouchers.no_condition'),
                'Expiry Date' => $expiry,
                'href' => route('vouchers.edit', $voucher->id),
                'is_active' => (int) $voucher->is_active,
            ];
        });

        return view('admin.vouchers.list', [
            'ready' => true,
            'headers' => $headers,
            'rows' => $rows,
            'data' => $data,
            'url' => '/admin/vouchers',
        ]);
    }

    public function edit(Request $request, $id = null)
    {
        if (! Voucher::ready()) {
            return redirect()->route('vouchers.list')->with('error', __('vouchers.not_ready'));
        }

        $voucher = $id ? Voucher::findOrFail($id) : new Voucher(['is_active' => true]);
        $supportsCodes = Voucher::supportsCodes();

        if ($request->isMethod('post')) {
            AmountFormat::normalizeRequest($request, ['amount', 'min_order_amount']);
            $hasCondition = $request->boolean('has_condition');
            $usesCode = $supportsCodes && $request->input('mode') === 'code';
            $request->merge(['code' => $usesCode ? Voucher::normalizeCode($request->input('code')) : null]);

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'mode' => 'nullable|in:auto,code',
                'code' => $usesCode ? [
                    'required',
                    'string',
                    'max:50',
                    'regex:/^[A-Z0-9_-]+$/',
                    function ($attribute, $value, $fail) use ($voucher) {
                        $taken = Voucher::codeExists($value, $voucher->id)
                            || discountCodes::query()->whereRaw('UPPER(code) = ?', [$value])->exists();
                        if ($taken) {
                            $fail(__('vouchers.code_taken'));
                        }
                    },
                ] : 'nullable',
                'amount' => 'required|numeric|gt:0|max:99999999.99',
                'min_order_amount' => [Rule::requiredIf($hasCondition), 'nullable', 'numeric', $hasCondition ? 'gt:0' : 'min:0', 'max:99999999.99'],
                'expiry_date' => 'nullable|date',
                'is_active' => 'nullable|boolean',
            ], [
                'code.regex' => __('vouchers.code_invalid'),
            ]);

            $voucher->fill([
                'name' => trim($validated['name']),
                'amount' => round((float) $validated['amount'], 2),
                'min_order_amount' => $hasCondition ? round((float) $validated['min_order_amount'], 2) : null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);
            if ($supportsCodes) {
                $voucher->code = $usesCode ? $validated['code'] : null;
            }
            $voucher->save();

            return $this->redirectToAdminList($request, 'vouchers.list', 'vouchers', $voucher->id, __('admin.saved'));
        }

        return view('admin.vouchers.edit', compact('voucher', 'supportsCodes'));
    }

    public function toggle($id)
    {
        abort_unless(Voucher::ready(), 404);

        $voucher = Voucher::findOrFail($id);
        $voucher->is_active = ! $voucher->is_active;
        $voucher->save();

        return back()->with('success', __('admin.status_toggled'));
    }
}
