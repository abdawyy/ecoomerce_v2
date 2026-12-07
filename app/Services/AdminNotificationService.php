<?php

namespace App\Services;

use App\Events\AdminNotificationsUpdated;
use App\Models\GuestUser;
use App\Models\Message;
use App\Models\orders;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\OrderStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminNotificationService
{
    public function recentDays(): int
    {
        return 7;
    }

    public function counts(): array
    {
        $since = now()->subDays($this->recentDays());

        return [
            'pending_orders' => orders::whereIn('status', OrderStatus::pendingValues())->count(),
            'unread_messages' => $this->unreadMessagesCount(),
            'new_users' => User::where('created_at', '>=', $since)->count(),
            'new_guests' => GuestUser::where('created_at', '>=', $since)->count(),
        ];
    }

    public function visibleCounts(): array
    {
        $counts = $this->counts();
        $admin = Auth::guard('admin')->user();
        if (! $admin) {
            return $counts;
        }

        if (! $admin->allows('orders')) {
            $counts['pending_orders'] = 0;
        }
        if (! $admin->allows('messages')) {
            $counts['unread_messages'] = 0;
        }
        if (! $admin->allows('customers')) {
            $counts['new_users'] = 0;
            $counts['new_guests'] = 0;
        }

        return $counts;
    }

    public function unreadMessagesCount(): int
    {
        if (! Schema::hasTable('messages')) {
            return 0;
        }

        if (Schema::hasColumn('messages', 'read_at')) {
            return Message::whereNull('read_at')->count();
        }

        return Message::where('created_at', '>=', now()->subDays($this->recentDays()))->count();
    }

    public function markMessagesRead(): void
    {
        if (Schema::hasTable('messages') && Schema::hasColumn('messages', 'read_at')) {
            Message::whereNull('read_at')->update(['read_at' => now()]);
        }

        $this->broadcast();
    }

    public function broadcast(?array $toast = null): void
    {
        try {
            broadcast(new AdminNotificationsUpdated($this->counts(), $toast));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function feedPayload(int $limit = 15): array
    {
        return $this->activityFeed($limit, true)
            ->filter(fn ($item) => $this->feedVisible($item['type']))
            ->map(function ($item) {
            return [
                'type' => $item['type'],
                'title' => $item['title'],
                'subtitle' => $item['subtitle'],
                'url' => $item['url'],
                'icon' => $item['icon'],
                'variant' => $item['variant'],
                'at' => optional($item['at'])->toIso8601String(),
                'ago' => optional($item['at'])->diffForHumans(),
            ];
        })->values()->all();
    }

    protected function feedVisible(string $type): bool
    {
        $permission = [
            'order' => 'orders',
            'message' => 'messages',
            'user' => 'customers',
            'guest' => 'customers',
        ][$type] ?? null;

        $admin = Auth::guard('admin')->user();

        return $permission !== null && AdminAccess::allows($admin, $permission);
    }

    public function recentUnreadMessages(int $limit = 5)
    {
        if (! Schema::hasTable('messages')) {
            return collect();
        }

        $query = Message::query()->orderByDesc('created_at');

        if (Schema::hasColumn('messages', 'read_at')) {
            $query->whereNull('read_at');
        } else {
            $query->where('created_at', '>=', now()->subDays($this->recentDays()));
        }

        return $query->limit($limit)->get();
    }

    public function recentUsers(int $limit = 5)
    {
        return User::where('created_at', '>=', now()->subDays($this->recentDays()))
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function recentGuests(int $limit = 5)
    {
        return GuestUser::where('created_at', '>=', now()->subDays($this->recentDays()))
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function activityFeed(int $limit = 15, bool $pendingOrdersOnly = false): \Illuminate\Support\Collection
    {
        $items = collect();

        $orders = orders::with(['user', 'guestUser'])->orderByDesc('created_at');
        if ($pendingOrdersOnly) {
            $orders->whereIn('status', OrderStatus::pendingValues());
        }

        foreach ($orders->limit($pendingOrdersOnly ? $limit : 8)->get() as $order) {
            $customer = $order->user?->name ?? $order->guestUser?->name ?? __('dashboard.guest');
            $items->push([
                'type' => 'order',
                'at' => $order->created_at,
                'title' => __('dashboard.activity_order', ['id' => $order->id]),
                'subtitle' => $customer.' · '.number_format($order->total_amount, 0).' '.__('dashboard.currency'),
                'url' => route('order.show', $order->id),
                'icon' => 'bi-cart3',
                'variant' => 'warning',
            ]);
        }

        foreach ($this->recentUnreadMessages(8) as $message) {
            $items->push([
                'type' => 'message',
                'at' => $message->created_at,
                'title' => __('dashboard.activity_message', ['name' => $message->name]),
                'subtitle' => \Illuminate\Support\Str::limit($message->message, 60),
                'url' => route('admin.contact.show', $message->id),
                'icon' => 'bi-envelope',
                'variant' => 'danger',
            ]);
        }

        foreach ($this->recentUsers(5) as $user) {
            $items->push([
                'type' => 'user',
                'at' => $user->created_at,
                'title' => __('dashboard.activity_user', ['name' => $user->name]),
                'subtitle' => $user->email,
                'url' => route('user.show', $user->id),
                'icon' => 'bi-person-plus',
                'variant' => 'info',
            ]);
        }

        foreach ($this->recentGuests(5) as $guest) {
            $items->push([
                'type' => 'guest',
                'at' => $guest->created_at,
                'title' => __('dashboard.activity_guest', ['name' => $guest->name]),
                'subtitle' => $guest->email,
                'url' => route('admin.guest.show', $guest->id),
                'icon' => 'bi-person-badge',
                'variant' => 'info',
            ]);
        }

        return $items->filter(fn ($item) => $item['at'] !== null)
            ->sortByDesc('at')
            ->take($limit)
            ->values();
    }
}
