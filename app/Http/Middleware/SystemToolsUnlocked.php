<?php

namespace App\Http\Middleware;

use App\Support\SystemTools;
use Closure;
use Illuminate\Http\Request;

/**
 * Database Backup and Migrate Specific open only after the tools password is entered in
 * Profile Settings > Developer Tools. Otherwise: JSON 423 for AJAX, else back to that tab.
 */
class SystemToolsUnlocked
{
    public function handle(Request $request, Closure $next)
    {
        if (SystemTools::isUnlocked()) {
            return $next($request);
        }

        $message = 'Developer tools are locked. Enter the tools password in Profile Settings > Developer Tools.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message, 'locked' => true], 423);
        }

        return redirect()->to(route('profile-settings.index') . '#developer-tools')->with('error', $message);
    }
}
