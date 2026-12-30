<?php

namespace App\Http\Controllers\Acl;

use App\Http\Controllers\Controller;
use App\Support\SystemTools;
use Illuminate\Http\Request;

/** Profile Settings > Developer Tools: unlock with the tools password, or lock again. */
class SystemToolsController extends Controller
{
    public function unlock(Request $request)
    {
        abort_unless(SystemTools::canSeeAny(), 403, 'You do not have permission for the developer tools.');

        if (!SystemTools::hasPassword()) {
            return response()->json([
                'success' => false,
                'message' => 'The tools password is not set on this server (TOOLS_PASSWORD_HASH in .env).',
            ], 422);
        }

        if (!SystemTools::checkPassword($request->input('password'))) {
            return response()->json(['success' => false, 'message' => 'Wrong password.'], 422);
        }

        // New session id after a successful unlock, as after a login
        $request->session()->regenerate();
        SystemTools::unlock();

        return response()->json([
            'success' => true,
            'message' => 'Developer tools unlocked.',
            'unlocked_until' => SystemTools::unlockedUntil(),
        ]);
    }

    public function lock()
    {
        SystemTools::lock();

        return response()->json(['success' => true, 'message' => 'Developer tools locked.']);
    }
}
