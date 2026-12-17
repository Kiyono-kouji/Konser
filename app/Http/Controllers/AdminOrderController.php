<?php

namespace App\Http\Controllers;

use App\Mail\OrderAcceptedEmail;
use App\Models\TicketRegistration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['all', ...TicketRegistration::STATUSES])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $statusFilter = $validated['status'] ?? 'all';
        $searchQuery = isset($validated['q']) ? trim($validated['q']) : '';

        $query = TicketRegistration::query()->latest();

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        if ($searchQuery !== '') {
            $escaped = addcslashes($searchQuery, '%_\\');
            $like = '%' . $escaped . '%';
            $numericId = ctype_digit($searchQuery) ? (int) $searchQuery : null;

            $query->where(function ($sub) use ($like, $numericId) {
                $sub->where('buyer_name', 'like', $like)
                    ->orWhere('buyer_email', 'like', $like);

                if ($numericId !== null) {
                    $sub->orWhere('id', $numericId);
                }
            });
        }

        $orders = $query->get();

        if ($statusFilter === 'all' && $searchQuery === '') {
            $stats = [
                'total' => $orders->count(),
                'pending' => $orders->where('status', TicketRegistration::STATUS_PENDING)->count(),
                'accepted' => $orders->where('status', TicketRegistration::STATUS_ACCEPTED)->count(),
                'rejected' => $orders->where('status', TicketRegistration::STATUS_REJECTED)->count(),
                'confirmed_revenue' => (int) $orders->where('status', TicketRegistration::STATUS_ACCEPTED)->sum('total'),
            ];
        } else {
            $allCounts = TicketRegistration::query()
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    COALESCE(SUM(CASE WHEN status = 'accepted' THEN total ELSE 0 END), 0) as confirmed_revenue
                ")
                ->first();

            $stats = [
                'total' => (int) ($allCounts->total ?? 0),
                'pending' => (int) ($allCounts->pending ?? 0),
                'accepted' => (int) ($allCounts->accepted ?? 0),
                'rejected' => (int) ($allCounts->rejected ?? 0),
                'confirmed_revenue' => (int) ($allCounts->confirmed_revenue ?? 0),
            ];
        }

        $supabaseUser = $request->attributes->get('supabase_user');

        return view('admin.orders', compact('orders', 'stats', 'statusFilter', 'searchQuery', 'supabaseUser'));
    }

    public function accept(Request $request, TicketRegistration $registration): JsonResponse|RedirectResponse
    {
        $admin = $request->attributes->get('supabase_user');

        $updated = DB::transaction(function () use ($registration, $admin): bool {
            $affected = TicketRegistration::query()
                ->whereKey($registration->id)
                ->where('status', TicketRegistration::STATUS_PENDING)
                ->update([
                    'status' => TicketRegistration::STATUS_ACCEPTED,
                    'reviewed_by' => $admin['email'],
                    'reviewed_at' => now(),
                ]);

            return $affected > 0;
        });

        if (! $updated) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Only pending orders can be accepted.'], 422);
            }

            return back()->with('error', 'Only pending orders can be accepted.');
        }

        $registration->refresh();
        $emailSent = true;
        try {
            Mail::to($registration->buyer_email)->send(new OrderAcceptedEmail($registration));
        } catch (\Throwable $e) {
            $emailSent = false;
            Log::warning('OrderAcceptedEmail skipped due to mail transport error.', [
                'order_id' => $registration->id,
                'error' => $e->getMessage(),
            ]);
        }

        $message = $emailSent
            ? "Order #{$registration->id} accepted and confirmation email sent."
            : "Order #{$registration->id} accepted (confirmation email skipped: SMTP unavailable).";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'email_sent' => $emailSent,
                'message' => $message,
                'order' => $registration,
            ]);
        }

        return back()->with('status', $message);
    }

    public function reject(Request $request, TicketRegistration $registration): JsonResponse|RedirectResponse
    {
        $admin = $request->attributes->get('supabase_user');

        $affected = TicketRegistration::query()
            ->whereKey($registration->id)
            ->where('status', TicketRegistration::STATUS_PENDING)
            ->update([
                'status' => TicketRegistration::STATUS_REJECTED,
                'reviewed_by' => $admin['email'],
                'reviewed_at' => now(),
            ]);

        if ($affected === 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Only pending orders can be rejected.'], 422);
            }

            return back()->with('error', 'Only pending orders can be rejected.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Order #{$registration->id} rejected.",
                'order' => $registration->fresh(),
            ]);
        }

        return back()->with('status', "Order #{$registration->id} marked as rejected.");
    }
}
