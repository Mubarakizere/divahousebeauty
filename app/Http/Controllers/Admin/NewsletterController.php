<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterEmail;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $sort   = (string) $request->input('sort', 'latest');

        $all = NewsletterSubscriber::all(['id', 'email', 'created_at']);

        $stats = [
            'total'      => $all->count(),
            'this_week'  => $all->filter(fn ($s) => $s->created_at && $s->created_at->gte(now()->subDays(7)))->count(),
            'this_month' => $all->filter(fn ($s) => $s->created_at && $s->created_at->gte(now()->startOfMonth()))->count(),
            'domains'    => $all->map(fn ($s) => strtolower((string) str($s->email)->after('@')))->filter()->unique()->count(),
        ];

        $query = $this->buildFilteredQuery($request);
        $subscribers = $query->paginate(20)->withQueryString();
        $rowStart = ($subscribers->currentPage() - 1) * $subscribers->perPage();

        return view('admin.newsletter.index', compact(
            'subscribers',
            'stats',
            'search',
            'sort',
            'rowStart'
        ));
    }

    public function store(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190', 'unique:newsletter_subscribers,email'],
        ]);

        NewsletterSubscriber::create(['email' => $validated['email']]);

        return back()->with('success', "Added {$validated['email']} to newsletter subscribers.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $subscribers = $this->buildFilteredQuery($request)->get(['id', 'email', 'created_at']);
        $filename = 'newsletter_subscribers_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($subscribers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Email', 'Subscribed At']);

            foreach ($subscribers as $sub) {
                fputcsv($out, [
                    $sub->id,
                    $sub->email,
                    $sub->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:delete'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer', 'exists:newsletter_subscribers,id'],
        ]);

        $deleted = NewsletterSubscriber::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', "{$deleted} subscriber(s) removed.");
    }

    public function create()
    {
        $subscriberCount = NewsletterSubscriber::count();
        $recentSubscribers = NewsletterSubscriber::latest()->take(5)->get(['email', 'created_at']);

        return view('admin.newsletter.send', compact('subscriberCount', 'recentSubscribers'));
    }

    public function send(Request $request)
    {
        $mode = (string) $request->input('mode', 'all');

        $rules = [
            'subject' => 'required|string|max:255',
            'body'    => 'required|string',
        ];

        if ($mode === 'test') {
            $rules['test_email'] = 'required|email|max:190';
        }

        $validated = $request->validate($rules);

        if ($mode === 'test') {
            try {
                Mail::to($validated['test_email'])->send(new NewsletterEmail($validated['subject'], $validated['body']));

                return back()
                    ->withInput()
                    ->with('success', "Test email sent to {$validated['test_email']}.");
            } catch (\Throwable $e) {
                logger()->error("Failed test newsletter to {$validated['test_email']}: " . $e->getMessage());

                return back()
                    ->withInput()
                    ->with('error', 'Failed to send test email: ' . $e->getMessage());
            }
        }

        $subscribers = NewsletterSubscriber::all();

        if ($subscribers->isEmpty()) {
            return back()->withInput()->with('error', 'No subscribers found to send email to.');
        }

        $sent = 0;
        $failed = 0;

        foreach ($subscribers as $subscriber) {
            try {
                Mail::to($subscriber->email)->send(new NewsletterEmail($validated['subject'], $validated['body']));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                logger()->error("Failed to send newsletter to {$subscriber->email}: " . $e->getMessage());
            }
        }

        $message = "Newsletter sent to {$sent} of {$subscribers->count()} subscriber(s).";
        if ($failed > 0) {
            $message .= " {$failed} delivery error(s) logged.";
        }

        return redirect()->route('admin.newsletter.index')
            ->with($sent > 0 ? 'success' : 'error', $message);
    }

    public function destroy($id)
    {
        NewsletterSubscriber::findOrFail($id)->delete();

        return back()->with('success', 'Subscriber removed.');
    }

    private function buildFilteredQuery(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $sort   = (string) $request->input('sort', 'latest');

        $query = NewsletterSubscriber::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('email', 'like', '%' . $search . '%');
                    if (ctype_digit($search)) {
                        $sub->orWhere('id', (int) $search);
                    }
                });
            });

        switch ($sort) {
            case 'oldest':
                $query->oldest();
                break;
            case 'email_asc':
                $query->orderBy('email');
                break;
            case 'email_desc':
                $query->orderByDesc('email');
                break;
            case 'latest':
            default:
                $query->latest();
                break;
        }

        return $query;
    }
}
