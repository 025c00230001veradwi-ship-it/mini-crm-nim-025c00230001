<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Contact;
use App\Services\Crm\ContactCsvExporter;
use App\Services\Crm\ContactListing;
use App\Services\Crm\ContactService;
use App\Services\Crm\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function __construct(
        private readonly ContactListing $listing,
        private readonly ContactService $contacts,
        private readonly UserService $users,
    ) {}

    #[Authorize('viewAny', Contact::class)]
    public function index(Request $request): View
    {
        return view('contacts.index', $this->listing->listFor($request->user(), $request));
    }

    #[Authorize('create', Contact::class)]
    public function create(): View
    {
        return view('contacts.create', [
            'contact' => new Contact,
            'salesUsers' => $this->users->getSalesOptions(),
        ]);
    }

    #[Authorize('create', Contact::class)]
    public function store(ContactRequest $request): RedirectResponse
    {
        $this->contacts->create($request->user(), $request->validated());

        return redirect()->route('contacts.index')->with('success', 'Customer berhasil ditambahkan.');
    }

    #[Authorize('view', 'contact')]
    public function show(Contact $contact): View
    {
        return view('contacts.show', ['contact' => $this->contacts->getDetail($contact)]);
    }

    #[Authorize('update', 'contact')]
    public function edit(Contact $contact): View
    {
        return view('contacts.edit', [
            'contact' => $contact,
            'salesUsers' => $this->users->getSalesOptions(),
        ]);
    }

    #[Authorize('update', 'contact')]
    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        $this->contacts->update($request->user(), $contact, $request->validated());

        return redirect()->route('contacts.show', $contact)->with('success', 'Data customer diperbarui.');
    }

    #[Authorize('delete', 'contact')]
    public function destroy(Contact $contact): RedirectResponse
    {
        if (! $this->contacts->delete($contact)) {
            return back()->with('error', 'Customer masih memiliki lead. Riwayat tidak dapat dihapus.');
        }

        return redirect()->route('contacts.index')->with('success', 'Customer berhasil dihapus.');
    }

    #[Authorize('export', Contact::class)]
    public function export(Request $request, ContactCsvExporter $exporter): StreamedResponse
    {
        return $exporter->download($this->listing->query($request->user(), $this->listing->params($request)));
    }
}
