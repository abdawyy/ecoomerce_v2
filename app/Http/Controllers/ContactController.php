<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\ContactRequest;
use App\Support\AdminAccess;
use App\Support\AdminListReturn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use App\Models\Message;



class ContactController extends Controller
{
    use \App\Traits\Apptraits;

    public $url = '/admin/contact';

    // Show the contact page
    public function show()
    {
        return view('contact_us');
    }
    public function send(ContactRequest $request)
    {
        $data = $request->safe()->only(['name', 'email', 'phone', 'message']);
        $ipKey = 'contact-send:'.$request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, 3) || RateLimiter::tooManyAttempts('contact-mail', 20)) {
            return back()->withInput()->withErrors(['message' => __('web.contact_limited')]);
        }

        Message::storeFromRequest($data);
        RateLimiter::hit($ipKey, 600);
        RateLimiter::hit('contact-mail', 3600);

        try {
            $this->sendToAdmin($data);
            $this->sendAutoReply($data);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', __('web.message_sent_successfully'));
    }

    // Handle the contact form submission
    protected function sendToAdmin(array $data): void
    {
        $locale = app()->getLocale();
        app()->setLocale('en');

        try {
            Mail::send('email.contact-admin', [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'body' => $data['message'],
            ], function ($message) use ($data) {
                $message->to(config('hayah.admin_email'))
                    ->subject(__('email.contact_admin_subject', ['name' => $data['name']], 'en'))
                    ->replyTo($data['email']);
            });
        } finally {
            app()->setLocale($locale);
        }
    }

    protected function sendAutoReply(array $data): void
    {
        $replyKey = 'contact-reply:'.strtolower(trim($data['email']));
        if (! Cache::add($replyKey, 1, now()->addHour())) {
            return;
        }

        $brand = app(\App\Services\BrandingService::class);
        $siteName = $brand->siteName();
        $from = $brand->supportEmail() ?: config('mail.from.address');

        Mail::send('email.contact-reply', [
            'name' => $data['name'],
            'siteName' => $siteName,
        ], function ($message) use ($data, $siteName, $from) {
            $message->to($data['email'])
                ->subject(__('email.contact_reply_subject', ['site' => $siteName]))
                ->from($from, $siteName);
        });
    }
    public function open($id)
    {
        $message = Message::find($id);

        if (! $message) {
            return redirect()->route('admin.contact.list')->with('error', __('messages.not_found'));
        }

        if (Schema::hasColumn('messages', 'read_at') && $message->read_at === null) {
            $message->read_at = now();
            $message->save();
        }

        $canDelete = AdminAccess::allows(Auth::guard('admin')->user(), 'messages_delete');

        return view('admin.contact.show', compact('message', 'canDelete'));
    }

    public function delete($id)
    {
        $isDeleted = self::deleteRecord(Message::class, $id);

        if ($isDeleted) {
            return redirect()
                ->to(AdminListReturn::href('messages', 'admin.contact.list'))
                ->with('success', __('messages.deleted'));
        }

        return redirect()
            ->route('admin.contact.list')
            ->with('error', __('messages.delete_failed'));
    }

    public function deleteAll()
    {
        Message::query()->delete();

        return redirect()
            ->route('admin.contact.list')
            ->with('success', __('messages.deleted_all'));
    }

    public function list(Request $request)
    {
        $this->rememberAdminListUrl('messages');
        // Get the filter parameters from the request
        $search = $request->input('search');
        $email = $request->input('email');
        $phone = $request->input('phone');

        // Define the mapping of headers to fields
        $headerMap = [
            'ID' => 'id',
            'Name' => 'name',
            'Email' => 'email',
            'Phone' => 'phone',
            'Message' => 'message',
            'Created At' => 'created_at',
        ];

        // Build query with filters
        $query = Message::query();
        
        // Apply search filter
        if ($search) {
            $query = $query->search($search, $headerMap);
        }
        
        // Apply email filter
        if ($email) {
            $query = $query->where('email', 'like', '%' . $email . '%');
        }
        
        // Apply phone filter
        if ($phone) {
            $query = $query->where('phone', 'like', '%' . $phone . '%');
        }
        
        // Paginate and preserve query parameters
        $data = $query->paginate(10)->appends(['search' => $search, 'email' => $email, 'phone' => $phone]); // 👈 This preserves filter parameters

        // Define the headers for the table
        $headers = ['ID', 'Name', 'Email', 'Phone', 'Message', 'Created At', 'Action'];

        $canDelete = AdminAccess::allows(Auth::guard('admin')->user(), 'messages_delete');
        $hasMessages = Message::query()->exists();

        // Prepare the rows by mapping through the types collection
        $rows = $data->map(function ($data) use ($canDelete) {
            $row = [
                'ID' => $data->id,
                'Name' => $data->name,
                'Email' => $data->email,
                'Phone' => $data->phone,
                'Message' => $data->message,
                'Created At' => $data->created_at->format('m/d/Y'),
                'href' => route('admin.contact.show', $data->id),
            ];

            if ($canDelete) {
                $row['delete_url'] = route('admin.contact.delete', $data->id);
            }

            return $row;
        });

        $url = $this->url;

        // Return the view with headers and rows data
        return view('admin.contact.list', compact('headers', 'rows', 'data', 'search', 'url', 'canDelete', 'hasMessages'));
    }
}
