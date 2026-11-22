<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Project;
use App\Support\Enquiries\EnquiryNotifier;
use Illuminate\Http\RedirectResponse;

class EnquiryController extends Controller
{
    /**
     * Store the enquiry first, notify second.
     *
     * The visitor always sees the same success message: whether the sales
     * email was delivered or not, the enquiry is in the admin inbox and
     * will be followed up. A failed email is recorded on the enquiry row
     * and in the log — it is never shown to the visitor as a failure, and
     * it never loses the enquiry.
     */
    public function store(StoreEnquiryRequest $request, EnquiryNotifier $notifier): RedirectResponse
    {
        $data = $request->validated();

        $project = isset($data['project_id'])
            ? Project::query()->published()->find($data['project_id'])
            : null;

        $enquiry = Enquiry::query()->create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'project_id' => $project?->getKey(),
            'purpose' => $data['purpose'],
            'message' => $data['message'],
            'source_page' => $data['source_page'] ?? $request->headers->get('referer'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $notifier->notify($enquiry);

        return redirect()
            ->back()
            ->with('enquiry_sent', true)
            ->withInput($request->except(['message', 'website']));
    }
}
