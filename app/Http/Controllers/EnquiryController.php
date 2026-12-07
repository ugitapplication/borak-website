<?php

namespace App\Http\Controllers;

use App\Enums\EnquiryPurpose;
use App\Http\Requests\StoreEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Project;
use App\Support\Enquiries\EnquiryNotifier;
use Illuminate\Http\JsonResponse;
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
     *
     * The book-a-call modal (ERA port, Phase 5) posts with
     * Accept: application/json and gets a JSON answer instead of a
     * redirect, so the modal can show its own success state without a
     * page reload. Normal form posts are untouched.
     */
    public function store(StoreEnquiryRequest $request, EnquiryNotifier $notifier): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $project = isset($data['project_id'])
            ? Project::query()->published()->find($data['project_id'])
            : null;

        // A landowner enquiry carries its plot with it. The Enquiry row
        // has no columns for location and size, so they are folded into
        // the top of the stored message, where the sales team reads them
        // first in the inbox.
        $message = $data['message'];

        if (($data['purpose'] ?? null) === EnquiryPurpose::Landowner->value) {
            $message = 'Land location: '.($data['land_location'] ?? '—')."\n"
                .'Plot size: '.($data['plot_size_katha'] ?? '—')." katha\n\n".$message;
        }

        // A site-visit enquiry carries its visit with it. The Enquiry
        // row has no columns for the day, the time or the party size,
        // so they are folded into the top of the stored message, where
        // the sales team reads them first in the inbox.
        if (($data['purpose'] ?? null) === EnquiryPurpose::SiteVisit->value
            && (filled($data['visit_date'] ?? null) || filled($data['visit_slot'] ?? null) || filled($data['guests'] ?? null))
        ) {
            $message = 'Site visit: '.($data['visit_date'] ?? '—').' at '.($data['visit_slot'] ?? '—')."\n"
                .'Guests: '.($data['guests'] ?? '—')."\n\n".$message;
        }

        $enquiry = Enquiry::query()->create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'project_id' => $project?->getKey(),
            'purpose' => $data['purpose'],
            'message' => $message,
            'source_page' => $data['source_page'] ?? $request->headers->get('referer'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $notifier->notify($enquiry);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Thank you. The Borak team will call you back.',
            ], 201);
        }

        return redirect()
            ->back()
            ->with('enquiry_sent', true)
            ->withInput($request->except(['message', 'website']));
    }
}
