<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ContactFormGuard
{
    public function siteKey(): string
    {
        return trim((string) config('services.recaptcha.site_key'));
    }

    public function enabled(): bool
    {
        return $this->siteKey() !== '' && trim((string) config('services.recaptcha.secret_key')) !== '';
    }

    public function required(?Request $request = null): bool
    {
        if ($this->enabled()) {
            return true;
        }

        $request ??= request();

        if ($this->isLiveHost((string) $request->getHost())) {
            return true;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && $this->isLiveHost($appHost)) {
            return true;
        }

        return ! app()->environment(['local', 'testing']);
    }

    protected function isLiveHost(string $host): bool
    {
        $host = strtolower(trim($host));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;

        return $host === 'truelabelegypt.com'
            || str_ends_with($host, '.truelabelegypt.com')
            || $host === '76.13.153.167';
    }

    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->enabled()) {
            return ! $this->required();
        }

        $token = trim((string) $token);
        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);
        } catch (\Throwable) {
            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }

    public function looksLikeSpam(string $message): bool
    {
        if (preg_match('/share\.google\//i', $message)) {
            return true;
        }

        $links = preg_match_all('/https?:\/\/|www\./i', $message) ?: 0;
        if ($links > 1) {
            return true;
        }

        if ($links < 1) {
            return false;
        }

        return (bool) preg_match('/prize|giveaway|розыгрыш|выигра|приз|ozon|акци/iu', $message);
    }
}
