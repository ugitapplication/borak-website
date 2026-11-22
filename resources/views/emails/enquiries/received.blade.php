<p>A new enquiry was submitted on the BORAK website. It is stored in the admin inbox (Enquiries) — reply from there so the follow-up is recorded.</p>

<p>
    <strong>Name:</strong> {{ $enquiry->name }}<br>
    <strong>Phone:</strong> {{ $enquiry->phone }}<br>
    @if (filled($enquiry->email))
        <strong>Email:</strong> {{ $enquiry->email }}<br>
    @endif
    <strong>Purpose:</strong> {{ $enquiry->purpose->label() }}<br>
    @if ($enquiry->project)
        <strong>Project:</strong> {{ $enquiry->project->name }}<br>
    @endif
    @if (filled($enquiry->source_page))
        <strong>Page:</strong> {{ $enquiry->source_page }}<br>
    @endif
    <strong>Received:</strong> {{ $enquiry->created_at->format('d M Y, h:i A') }}
</p>

<p><strong>Message:</strong></p>

<p>{{ $enquiry->message }}</p>
