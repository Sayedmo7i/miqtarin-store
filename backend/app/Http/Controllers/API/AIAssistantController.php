<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\AI\ChatRequest;
use App\Http\Requests\AI\MagicProductFillRequest;
use App\Services\AI\ProductMagicInputService;
use App\Services\AI\ShoppingAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AIAssistantController extends Controller
{
    public function __construct(
        private readonly ShoppingAssistantService $assistantService,
        private readonly ProductMagicInputService $magicInputService
    ) {
    }

    public function chat(ChatRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $sessionKey = $this->resolveSessionKey($request, $user?->id);

        if ($this->isCrossUserSessionForbidden($sessionKey, $user?->id)) {
            return response()->json([
                'error' => true,
                'message' => 'غير مصرح بالوصول إلى جلسة مستخدم آخر.',
                'code' => 403,
            ], 403);
        }

        $storeId = isset($validated['store_id'])
            ? (int) $validated['store_id']
            : ($request->hasSession() && $request->session()->has('store_id')
                ? (int) $request->session()->get('store_id')
                : null);

        $result = $this->assistantService->chat(
            message: $validated['message'],
            sessionKey: $sessionKey,
            userId: $user?->id,
            storeId: $storeId,
            dialect: $validated['dialect'] ?? null
        );

        return response()->json([
            'error' => false,
            'message' => 'OK',
            'data' => $result,
        ], 200);
    }

    public function history(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $sessionKey = $this->resolveSessionKey($request, $user?->id);

        if ($this->isCrossUserSessionForbidden($sessionKey, $user?->id)) {
            return response()->json([
                'error' => true,
                'message' => 'غير مصرح بالوصول إلى سجل محادثة مستخدم آخر.',
                'code' => 403,
            ], 403);
        }

        $limit = min(50, max(1, (int) $request->query('limit', 30)));
        $messages = $this->assistantService->getHistory($sessionKey, $limit);

        return response()->json([
            'error' => false,
            'session_id' => $sessionKey,
            'messages' => $messages,
        ], 200);
    }

    public function clear(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $sessionKey = $this->resolveSessionKey($request, $user?->id);

        if ($this->isCrossUserSessionForbidden($sessionKey, $user?->id)) {
            return response()->json([
                'error' => true,
                'message' => 'غير مصرح بمسح سجل محادثة مستخدم آخر.',
                'code' => 403,
            ], 403);
        }

        $deleted = $this->assistantService->clearHistory($sessionKey, $user?->id);

        return response()->json([
            'error' => false,
            'session_id' => $sessionKey,
            'deleted' => $deleted,
            'message' => 'تم مسح سجل المحادثة بنجاح.',
        ], 200);
    }

    public function magicProductFill(MagicProductFillRequest $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized',
                'code' => 401,
            ], 401);
        }

        $roleName = $user->role?->name;
        if ($roleName !== null && !in_array($roleName, ['super_admin', 'admin', 'editor', 'seller'], true)) {
            return response()->json([
                'error' => true,
                'message' => 'Forbidden',
                'code' => 403,
            ], 403);
        }

        $validated = $request->validated();
        $result = $this->magicInputService->extractFromText($validated['raw_text']);

        return response()->json([
            'error' => false,
            'message' => 'تم تحليل بيانات المنتج بنجاح.',
            'data' => $result,
        ], 200);
    }

    private function resolveSessionKey(Request $request, ?int $userId): string
    {
        $provided = trim((string) ($request->input('session_id') ?? $request->query('session_id') ?? ''));
        if ($provided !== '') {
            $sanitized = preg_replace('/[^A-Za-z0-9:_\-]/', '', $provided) ?? '';
            if ($sanitized !== '') {
                return mb_substr($sanitized, 0, 120, 'UTF-8');
            }
        }

        if ($userId !== null) {
            return 'user:' . $userId;
        }

        if ($request->hasSession()) {
            return 'web:' . $request->session()->getId();
        }

        return 'guest:' . sha1(($request->ip() ?? '127.0.0.1') . '|' . ($request->userAgent() ?? 'agent'));
    }

    private function isCrossUserSessionForbidden(string $sessionKey, ?int $userId): bool
    {
        if (!str_starts_with($sessionKey, 'user:')) {
            return false;
        }

        $targetId = (int) substr($sessionKey, 5);
        return $userId === null || $targetId !== $userId;
    }
}
