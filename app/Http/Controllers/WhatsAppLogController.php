<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'mode' => (string) $request->query('mode', ''),
        ];

        if (! array_key_exists($filters['status'], WhatsAppLog::STATUSES)) {
            $filters['status'] = '';
        }

        if (! array_key_exists($filters['mode'], WhatsAppLog::MODES)) {
            $filters['mode'] = '';
        }

        $logs = WhatsAppLog::query()
            ->with(['patient:id,full_name', 'mealPlan:id,title', 'user:id,name'])
            ->search($filters['q'])
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['mode'] !== '', fn ($query) => $query->where('mode', $filters['mode']))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $statusCounts = WhatsAppLog::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('whatsapp-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
        ]);
    }
}
