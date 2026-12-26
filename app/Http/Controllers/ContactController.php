<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'kind' => (string) $request->query('kind', ''),
        ];

        if (! array_key_exists($filters['status'], Contact::STATUSES)) {
            $filters['status'] = '';
        }

        if (! array_key_exists($filters['kind'], Contact::KINDS)) {
            $filters['kind'] = '';
        }

        $contacts = Contact::query()
            ->with('patient:id,full_name')
            ->search($filters['q'])
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['kind'] !== '', fn ($query) => $query->where('kind', $filters['kind']))
            ->orderByRaw('next_follow_up_at IS NULL')
            ->orderBy('next_follow_up_at')
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $statusCounts = Contact::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingFollowUps = Contact::query()
            ->whereNotIn('status', ['patient', 'inactive'])
            ->whereNotNull('next_follow_up_at')
            ->whereDate('next_follow_up_at', '<=', today()->addDays(7)->toDateString())
            ->count();

        return view('contacts.index', [
            'contacts' => $contacts,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'pendingFollowUps' => $pendingFollowUps,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Contact::class);

        return view('contacts.create', [
            'contact' => new Contact([
                'kind' => 'lead',
                'status' => 'lead',
            ]),
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $contact = Contact::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('contacts.index')
            ->with('success', "Contacto {$contact->full_name} agregado al directorio.");
    }

    public function edit(Contact $contact): View
    {
        Gate::authorize('update', $contact);

        $contact->load('patient:id,full_name');

        return view('contacts.edit', [
            'contact' => $contact,
        ]);
    }

    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update($request->validated());

        return redirect()
            ->route('contacts.index')
            ->with('success', 'Contacto actualizado.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        Gate::authorize('delete', $contact);

        $contact->delete();

        return redirect()
            ->route('contacts.index')
            ->with('success', 'Contacto eliminado del directorio.');
    }
}
