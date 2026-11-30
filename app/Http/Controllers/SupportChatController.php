<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupportChatController extends Controller
{
    public function customerMessages(Request $request): JsonResponse
    {
        $customer = $this->customer();
        $messages = $customer->supportMessages()
            ->where('id', '>', $this->afterId($request))
            ->oldest('id')
            ->limit(100)
            ->get();

        return response()->json([
            'messages' => $messages->map(fn (SupportMessage $message): array => $this->formatMessage($message)),
        ]);
    }

    public function storeCustomerMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $message = $this->customer()->supportMessages()->create([
            'sender' => 'customer',
            'body' => trim($validated['body']),
        ]);

        return response()->json(['message' => $this->formatMessage($message)], 201);
    }

    public function adminIndex(): View
    {
        $customers = Customer::query()
            ->whereHas('supportMessages')
            ->with('latestSupportMessage')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('support.index', [
            'customers' => $customers,
            'csrfToken' => csrf_token(),
        ]);
    }

    public function conversations(): JsonResponse
    {
        $customers = Customer::query()
            ->whereHas('supportMessages')
            ->with('latestSupportMessage')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'customers' => $customers->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
                'lastMessage' => $customer->latestSupportMessage?->body,
                'lastSender' => $customer->latestSupportMessage?->sender,
                'updatedAt' => $customer->latestSupportMessage?->created_at?->format('H:i'),
            ]),
        ]);
    }

    public function adminMessages(Request $request, Customer $customer): JsonResponse
    {
        $messages = $customer->supportMessages()
            ->where('id', '>', $this->afterId($request))
            ->oldest('id')
            ->limit(100)
            ->get();

        return response()->json([
            'messages' => $messages->map(fn (SupportMessage $message): array => $this->formatMessage($message)),
        ]);
    }

    public function storeAdminMessage(Request $request, Customer $customer): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $message = $customer->supportMessages()->create([
            'sender' => 'admin',
            'body' => trim($validated['body']),
        ]);

        return response()->json(['message' => $this->formatMessage($message)], 201);
    }

    private function customer(): Customer
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer instanceof Customer, 403);

        return $customer;
    }

    private function afterId(Request $request): int
    {
        return $request->validate([
            'after' => ['required', 'integer', 'min:0'],
        ])['after'];
    }

    /**
     * @return array{id: int, sender: string, body: string, sentAt: string}
     */
    private function formatMessage(SupportMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender' => $message->sender,
            'body' => $message->body,
            'sentAt' => $message->created_at?->format('H:i') ?? '',
        ];
    }
}
