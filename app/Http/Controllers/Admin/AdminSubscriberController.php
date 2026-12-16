<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;

class AdminSubscriberController extends Controller
{
    public function index(Request $request)
    {
        $query = Subscriber::query();

        if ($request->filled('search')) {
            $query->where('email', 'like', "%{$request->search}%");
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $subscribers = $query->latest()->paginate(20)->withQueryString();

        return view('admin.subscribers.index', compact('subscribers'));
    }

    public function toggleActive(Subscriber $subscriber)
    {
        $subscriber->update([
            'is_active' => ! $subscriber->is_active,
            'unsubscribed_at' => $subscriber->is_active ? null : now(),
        ]);

        $status = $subscriber->is_active ? 'reactivated' : 'marked as unsubscribed';

        return back()->with('success', "Subscriber {$subscriber->email} {$status}.");
    }

    public function destroy(Subscriber $subscriber)
    {
        $email = $subscriber->email;
        $subscriber->delete();

        return redirect()->route('admin.subscribers.index')->with('success', "Subscriber {$email} removed.");
    }

    public function export()
    {
        $subscribers = Subscriber::where('is_active', true)->latest()->get();
        $filename = 'newsletter-subscribers-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($subscribers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Email', 'Subscribed At']);

            foreach ($subscribers as $sub) {
                $email = (string) $sub->email;
                if ($email !== '' && in_array($email[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    $email = "'".$email;
                }
                fputcsv($handle, [
                    $sub->id,
                    $email,
                    $sub->created_at?->toIso8601String(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
