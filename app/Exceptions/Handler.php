<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax()) {
                return null;
            }

            $this->applyRequestLocale();

            $message = $this->tooManyRequestsMessage($request);
            $previous = $this->safePreviousUrl($request);

            if ($previous !== null) {
                return redirect()->to($previous)->with('error', $message);
            }

            $isCheckout = $request->is('checkout', 'checkout/*');

            return response()->view('errors.429', [
                'message' => $message,
                'backUrl' => $isCheckout ? route('checkout') : url('/'),
                'backLabel' => $isCheckout ? __('checkout.back_to_checkout') : __('web.home'),
            ], 429);
        });
    }

    protected function applyRequestLocale(): void
    {
        $locale = session('locale');

        if (in_array($locale, ['en', 'ar'], true)) {
            app()->setLocale($locale);
        }
    }

    protected function tooManyRequestsMessage(Request $request): string
    {
        if ($request->is('checkout', 'checkout/*')) {
            return __('checkout.too_many_attempts');
        }

        return __('web.too_many_attempts');
    }

    protected function safePreviousUrl(Request $request): ?string
    {
        $previous = url()->previous();

        if (! is_string($previous) || $previous === '') {
            return null;
        }

        $previousHost = parse_url($previous, PHP_URL_HOST);
        if (is_string($previousHost) && strcasecmp($previousHost, $request->getHost()) !== 0) {
            return null;
        }

        $previousPath = parse_url($previous, PHP_URL_PATH) ?: '/';
        if ($previousPath === $request->getPathInfo()) {
            return null;
        }

        return $previous;
    }
}
