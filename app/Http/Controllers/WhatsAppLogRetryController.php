<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppLog;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class WhatsAppLogRetryController extends Controller
{
    public function store(WhatsAppLog $whatsappLog, WhatsAppService $whatsApp): RedirectResponse
    {
        Gate::authorize('retry', $whatsappLog);

        try {
            $whatsApp->retry($whatsappLog);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Reenvío programado en la cola para '.$whatsappLog->phone.'.');
    }
}
