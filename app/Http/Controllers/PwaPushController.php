<?php
namespace App\Http\Controllers;

use App\Services\PwaPushSubscriptions;
use Illuminate\Http\Request;

/** Store/remove browser web-push subscriptions (students + faculty).
 *  Sending needs VAPID keys in .env (see config/pwa.php); no paid service. */
class PwaPushController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|string|max:512',
            'keys.p256dh' => 'nullable|string|max:255',
            'keys.auth' => 'nullable|string|max:255',
        ]);
        $access = $request->session()->get('mock_test_access');
        $userId = $request->user()?->id
            ?? (is_array($access) ? (int) ($access['user_id'] ?? 0) ?: null : null);
        $recordId = is_array($access) ? (int) ($access['student_record_id'] ?? 0) ?: null : null;
        abort_unless($userId, 401);
        PwaPushSubscriptions::store($userId, $recordId, $data['endpoint'],
            $data['keys']['p256dh'] ?? null, $data['keys']['auth'] ?? null,
            $request->userAgent());
        return response()->json(['ok' => true, 'configured' => PwaPushSubscriptions::configured()]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:512']);
        PwaPushSubscriptions::remove($data['endpoint']);
        return response()->json(['ok' => true]);
    }
}
