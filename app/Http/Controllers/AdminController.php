<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Admin;
use App\Models\Role;
use App\Support\AdminAccess;
use App\Traits\Apptraits;
use App\Models\orders;
use App\Models\User;
use App\Services\AdminCustomerProfileService;
use App\Services\AnalyticsService;
use App\Services\AdminNotificationService;
use App\Services\BostaLogistics;
use App\Services\OrderStatusNotifier;
use App\Support\OrderStatus;
use Carbon\Carbon;

class AdminController extends Controller
{
    /**
     * Show the login form for admin.
     */
    use Apptraits;

    public $model = 'App\Models\Admin';

    public function showLoginForm()
    {
        return view('admin.login');
    }

    /**
     * Handle the admin login request.
     */
    public function login(Request $request)
    {
        // Validate the login request
        $request->validate([

            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);


        if (Auth::guard('admin')->attempt([
            'email' => $request->email,
            'password' => $request->password,
            'is_active' => 1,
        ])) {
            $home = AdminAccess::homeRouteName(Auth::guard('admin')->user());
            if (! $home) {
                Auth::guard('admin')->logout();

                return redirect()->route('admin.login')->with('error', __('admin.no_access'));
            }

            return redirect()->route($home)->with('success', __('admin.login_success'));
        }

        // Return with error if login failed
        return back()->withErrors(['email' => __('admin.invalid_credentials')])->withInput();
    }
    public function logout(Request $request)
    {
        // Log out the admin user
        Auth::guard('admin')->logout();

        // Invalidate the session and regenerate the CSRF token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Redirect to the login page with a success message
        return redirect()->route('admin.login')->with('success', __('admin.logged_out'));
    }





    /**
     * Show the registration form for admin.
     */
    public function showRegisterForm()
    {
        return view('admin.register');
    }

    /**
     * Handle the admin registration request.
     */
    public function register(Request $request)
    {
        // Validate the registration request
        $request->validate([
            'username' => 'required|string|max:255|unique:admins',
            'email' => 'required|email|unique:admins',
            'password' => 'required|min:6|confirmed',
        ]);

        // Create a new admin
        Admin::create([
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Redirect to the admin login page after registration
        return redirect()->route('admin.login')->with('success', __('admin.registered'));
    }

    /**
     * Show the admin dashboard (only accessible when logged in).
     */
    public function index(AnalyticsService $analytics, AdminNotificationService $notifications)
    {
        $totalUsers = User::count();
        $totalOrders = orders::count();
        $totalAmount = (float) orders::whereIn('status', OrderStatus::completedValues())->sum('total_amount');

        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        $weekStart = Carbon::today()->subDays(6)->startOfDay();

        $todayKpis = $analytics->dashboardKpis($todayStart, $todayEnd);
        $todaySales = $todayKpis['current']['sales'];
        $weekSales = $analytics->salesSummary($weekStart, $todayEnd);

        $notify = $notifications->counts();
        $pendingOrders = $notify['pending_orders'];
        $liveCount = $analytics->liveVisitorCount();

        $activityFeed = $notifications->activityFeed(15);

        $chartRevenue = $analytics->revenueTrend($weekStart, $todayEnd);
        $chartViews = $analytics->viewsTrend($weekStart, $todayEnd);

        return view('admin.index', compact(
            'totalUsers',
            'totalOrders',
            'totalAmount',
            'todaySales',
            'weekSales',
            'todayKpis',
            'pendingOrders',
            'notify',
            'liveCount',
            'activityFeed',
            'chartRevenue',
            'chartViews',
        ));
    }

    public function dashboardStats(Request $request, AnalyticsService $analytics, AdminNotificationService $notifications)
    {
        $sinceOrderId = (int) $request->get('since_order_id', 0);
        $sinceUserId = (int) $request->get('since_user_id', 0);
        $sinceGuestId = (int) $request->get('since_guest_id', 0);
        $sinceMessageId = (int) $request->get('since_message_id', 0);

        $notify = $notifications->counts();

        $newOrdersQuery = orders::with(['user', 'guestUser'])
            ->when($sinceOrderId > 0, fn ($q) => $q->where('id', '>', $sinceOrderId))
            ->orderByDesc('id')
            ->limit(5);

        $newUsersQuery = User::query()
            ->when($sinceUserId > 0, fn ($q) => $q->where('id', '>', $sinceUserId))
            ->orderByDesc('id')
            ->limit(5);

        $newGuestsQuery = \App\Models\GuestUser::query()
            ->when($sinceGuestId > 0, fn ($q) => $q->where('id', '>', $sinceGuestId))
            ->orderByDesc('id')
            ->limit(5);

        $newMessagesQuery = \App\Models\Message::query()
            ->when($sinceMessageId > 0, fn ($q) => $q->where('id', '>', $sinceMessageId))
            ->orderByDesc('id')
            ->limit(5);

        return response()->json([
            'live_count' => $analytics->liveVisitorCount(),
            'pending_orders' => $notify['pending_orders'],
            'unread_messages' => $notify['unread_messages'],
            'new_users' => $notify['new_users'],
            'new_guests' => $notify['new_guests'],
            'today_revenue' => (float) $analytics->salesSummary(Carbon::today()->startOfDay(), Carbon::today()->endOfDay())['revenue'],
            'today_orders' => $analytics->salesSummary(Carbon::today()->startOfDay(), Carbon::today()->endOfDay())['orders'],
            'latest_order_id' => (int) orders::max('id'),
            'latest_user_id' => (int) User::max('id'),
            'latest_guest_id' => (int) \App\Models\GuestUser::max('id'),
            'latest_message_id' => (int) \App\Models\Message::max('id'),
            'new_order_items' => $newOrdersQuery->get()->map(fn ($order) => [
                'id' => $order->id,
                'total' => (float) $order->total_amount,
                'status' => $order->status,
                'customer' => $order->user?->name ?? $order->guestUser?->name ?? __('dashboard.guest'),
                'created_at' => $order->created_at?->diffForHumans(),
                'url' => route('order.show', $order->id),
            ]),
            'new_user_items' => $newUsersQuery->get()->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->diffForHumans(),
                'url' => route('user.show', $user->id),
            ]),
            'new_guest_items' => $newGuestsQuery->get()->map(fn ($guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'email' => $guest->email,
                'created_at' => $guest->created_at?->diffForHumans(),
                'url' => route('admin.guest.show', $guest->id),
            ]),
            'new_message_items' => $newMessagesQuery->get()->map(fn ($message) => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'preview' => \Illuminate\Support\Str::limit($message->message, 60),
                'created_at' => $message->created_at?->diffForHumans(),
                'url' => route('admin.contact.show', $message->id),
            ]),
        ]);
    }
    public function list(Request $request)
    {
        $this->rememberAdminListUrl('admins');
        // Get the search parameter from the request
        $search = $request->input('search');

        // Define the mapping of headers to fields
        $headerMap = [
            'ID' => 'id',
            'Name' => 'username',
            'Email' => 'email',
            'Created At' => 'created_at',

        ];

        // Use the search scope defined in the AppTrait
        $admins = Admin::visible()
            ->with(['creator', 'updater', 'role'])
            ->search($search, $headerMap)
            ->paginate(10)
            ->appends(['search' => $search]);

        // Define the headers for the table
        $headers = ['ID', 'Name', 'Email', 'Role', 'Created By', 'Created At', 'Modified By', 'Modified At', 'Action'];

        // Prepare the rows by mapping through the admins collection
        $rows = $admins->map(function ($admin) {
            $roleKey = $admin->role?->key;
            $roleLabel = $roleKey ? __('admin_roles.'.$roleKey) : '—';
            if ($roleKey && $roleLabel === 'admin_roles.'.$roleKey) {
                $roleLabel = $roleKey;
            }

            return [
                'ID' => $admin->id,
                'Name' => $admin->username,
                'Email' => $admin->email,
                'Role' => $roleLabel,
                'Created By' => $admin->creator->username ?? '—',
                'Created At' => $admin->created_at?->format('m/d/Y H:i') ?? '—',
                'Modified By' => $admin->updater->username ?? '—',
                'Modified At' => $admin->updated_at?->format('m/d/Y H:i') ?? '—',
                'href' => route('admin.edit', $admin->id),
                'is_active' => $admin->is_active,
            ];
        });
        $url = '/admin';

        // Return the view with headers and rows data
        return view('admin.admin.list', compact('headers', 'rows', 'admins', 'search', 'url'));
    }

    public function create(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'username' => 'required|string|max:255|unique:admins',
                'email' => 'required|email|unique:admins',
                'password' => 'required|min:6|confirmed',
                'role_id' => 'required|exists:roles,id',
            ]);

            $admin = new Admin([
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'is_active' => 1,
                'role_id' => $request->integer('role_id'),
            ]);
            $admin->stampCurrentAdmin(true);
            $admin->save();

            return $this->redirectToAdminList(
                $request,
                'admin.list',
                'admins',
                $admin->id,
                __('admin_list.created')
            );
        }

        return view('admin.admin.edit', [
            'model' => null,
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    public function edit(Request $request, $id)
    {
        $model = Admin::with(['creator', 'updater'])->find($id);
        if (! $model || $model->isHidden()) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            $request->validate([
                'username' => 'required|string|max:255|unique:admins,username,'.$model->id,
                'email' => 'required|email|unique:admins,email,'.$model->id,
                'password' => 'nullable|min:6|confirmed',
                'role_id' => 'required|exists:roles,id',
            ]);

            $nextRole = Role::query()->find($request->integer('role_id'));
            if (($model->isLastSuper() || $model->isOnlyActiveSuper()) && $nextRole?->key !== AdminAccess::SUPER) {
                return back()->withInput()->with('error', __('admin_list.last_super'));
            }

            $model->username = $request->username;
            $model->email = $request->email;
            $model->role_id = $request->integer('role_id');
            if ($request->filled('password')) {
                $model->password = Hash::make($request->password);
            }
            $model->stampCurrentAdmin();
            $model->save();

            return $this->redirectToAdminList(
                $request,
                'admin.list',
                'admins',
                $model->id,
                __('admin_list.updated')
            );
        }

        return view('admin.admin.edit', [
            'model' => $model,
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    public function delete($id)
    {
        $admin = Admin::find($id);
        if (! $admin || $admin->isHidden()) {
            abort(404);
        }

        if ($admin->isLastSuper() || $admin->isOnlyActiveSuper()) {
            return redirect()->back()->with('error', __('admin_list.last_super'));
        }

        // Call the deleteRecord function from the trait
        $isDeleted = self::deleteRecord($this->model, $id);

        // Handle the flash message based on the result
        if ($isDeleted) {
            // Success flash message
            return redirect()->back()->with('success', __('admin.record_deleted'));
        } else {
            // Failure flash message
            return redirect()->back()->with('error', __('admin.record_delete_failed'));
        }
    }
    public function orderList(Request $request)
    {
        $this->rememberAdminListUrl('orders');
        // Get the filter parameters from the request
        $search = $request->input('search');
        $status = $request->input('status');
        $id = $request->input('id');

        // Define the mapping of headers to fields
        $headerMap = [
            'ID' => 'id',
            'User' => 'user.name',
            'Email' => 'user.email',
            'Guest User' => 'guestUser.name',
            'Guest Email' => 'guestUser.email',
            'Total Amount' => 'total_amount',
            'Status' => 'status',
            'Code' => 'discountCodes.code',
            'City' => 'cities.name',
            'Created At' => 'created_at',
        ];

        // Build query with filters
        $query = orders::with('user', 'guestUser', 'discountCodes', 'cities');

        // Apply search filter
        if ($search) {
            $query = $query->search($search, $headerMap);
        }

        // Apply id filter (exact match)
        if ($id) {
            $query = $query->where('id', $id);
        }
        
        // Apply status filter
        if ($status) {
            $query = $query->whereIn('status', OrderStatus::listFilterValues($status));
        }

        // Paginate and preserve query parameters
        $data = $query->paginate(10)->appends(['search' => $search, 'status' => $status, 'id' => $id]); // 👈 This preserves filter parameters

        // Define the headers for the table
        $headers = ['ID', 'Name', 'Email', 'Total Amount', 'Code', 'City', 'Status', 'Created At', 'Action'];

        // Prepare the rows by mapping through the data collection
        $rows = $data->map(function ($order) {
            $name = $order->user->name ?? $order->guestUser->name ?? 'N/A';
            $email = $order->user->email ?? $order->guestUser->email ?? 'N/A';
            $code = $order->discountCodes->code ?? 'N/A';
            $city = $order->cities->name ?? 'N/A';
            $createdAt = $order->created_at ? $order->created_at->format('m/d/Y') : 'N/A';

            return [
                'ID' => $order->id,
                'Name' => $name,
                'Email' => $email,
                'Total Amount' => $order->total_amount,
                'Code' => $code,
                'City' => $city,
                'Status' => OrderStatus::normalize($order->status),
                'Created At' => $createdAt,
                'href' => route('order.show', $order->id),
                'status_url' => route('order.changeStatus', $order->id),
            ];
        });


        $url = '/admin/order';
        return view('admin.order.list', compact('headers', 'rows', 'data', 'search', 'url'));
    }
    public function orderShow($id)
    {
        // Retrieve the order with its related data, including product and size for orderItems
        $order = orders::with([
            'user',
            'user.address',            // Load user and their address
            'guestUser',               // In case the order belongs to a guest
            'guestUser.address',       // Guest user address
            'discountCodes',           // Discount codes
            'cities',                  // City of the order
            'orderItems.product',      // Product details
            'orderItems.productItems', // Product sizes/items
            'payments',
            'address'          // Load all payments related to the order
        ])->find($id);

        // Check if the order exists
        if (!$order) {
            // Redirect back with an error message if the order is not found
            return redirect()->back()->with('error', __('admin.order_not_found'));
        }

        // Pass the order data to the view
        return view('admin.order.show', compact('order'));
    }

    public function downloadInvoice($id, \App\Services\PdfService $pdf)
    {
        $order = orders::with([
            'user', 'guestUser', 'discountCodes', 'cities', 'address',
            'orderItems.product', 'payments',
        ])->findOrFail($id);

        return $pdf->streamInvoice($order);
    }

    public function changeOrderStatus(Request $request, $id)
    {
        $order = orders::find($id);

        if (!$order) {
            return redirect()->back()->with('error', __('admin.order_not_found'));
        }

        // Validate and update the status
        $request->validate([
            'status' => OrderStatus::validationRule(),
        ]);

        $from = OrderStatus::normalize($order->status);
        $to = OrderStatus::normalize($request->status);

        try {
            $order->transitionTo($request->status);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($from === $to) {
            return redirect()->back()->with('success', __('admin.order_status_updated'));
        }

        $result = app(OrderStatusNotifier::class)->notify($order, $from, $to);

        if ($to === OrderStatus::PROCESSING) {
            try {
                app(BostaLogistics::class)->createForOrder($order->fresh());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if ($to === OrderStatus::CANCELLED) {
            try {
                app(BostaLogistics::class)->cancel($order->fresh());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return match ($result) {
            OrderStatusNotifier::SENT => redirect()->back()->with('success', __('admin.order_status_updated_email_sent')),
            OrderStatusNotifier::UNCHANGED => redirect()->back()->with('success', __('admin.order_status_updated')),
            default => redirect()->back()->with('error', __('admin.order_status_updated_email_failed')),
        };
    }
    public function userShow($id, AdminCustomerProfileService $profiles)
    {
        $user = User::find($id);

        if (! $user) {
            return redirect()->back()->with('error', __('admin.user_not_found'));
        }

        $profile = $profiles->fromUser($user);

        return view('admin.user.show', compact('profile'));
    }
    public function toggleUserStatus($id)
    {
        $admin = Admin::findOrFail($id);
        if ($admin->isHidden()) {
            abort(404);
        }

        if ($admin->is_active && ($admin->isLastSuper() || $admin->isOnlyActiveSuper())) {
            return back()->with('error', __('admin_list.last_super'));
        }

        self::toggleStatus($admin);
        $admin->stampCurrentAdmin();
        $admin->save();

        return back()->with('success', __('admin.status_toggled'));
    }
}
