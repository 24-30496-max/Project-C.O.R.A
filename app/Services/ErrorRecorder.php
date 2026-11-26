<?php

namespace App\Services;

use App\Models\ErrorLog;
use Throwable;

/** Saves unexpected server errors so the Owner/Admin can review them on the "Error log" page. */
class ErrorRecorder
{
    public static function record(Throwable $e): void
    {
        try {
            $request = app()->runningInConsole() ? null : request();

            ErrorLog::create([
                'level' => 'error',
                'exception' => mb_substr($e::class, 0, 191),
                'message' => mb_substr($e->getMessage(), 0, 2000),
                'file' => mb_substr(str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()), 0, 255),
                'line' => $e->getLine(),
                'method' => $request?->method(),
                'url' => $request ? mb_substr($request->path(), 0, 500) : null,
                'user_id' => $request?->user()?->id,
            ]);
        } catch (Throwable) {
            // If the database itself is the problem there is nothing more we can do here.
        }
    }
}
