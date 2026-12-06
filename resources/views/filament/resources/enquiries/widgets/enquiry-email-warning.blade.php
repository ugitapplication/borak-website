<div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-400/40 dark:bg-amber-400/10 dark:text-amber-100">
    <p class="font-semibold">No enquiry email is configured</p>
    @php
        // The settings link is only shown to someone who may open the
        // settings page: the widget also renders on the dashboard for
        // users without that permission, and the URL must not leak
        // into their page.
        $canViewSettings = auth()->user()?->can(\App\Support\Permissions::SETTINGS_VIEW) ?? false;
    @endphp
    <p class="mt-1">Website enquiries are stored in this inbox, but no email is sent to the sales team until an address is set. Add an “Enquiries go to” address (or a Primary email) in
        @if ($canViewSettings)
            <a href="{{ \App\Filament\Pages\ManageSettings::getUrl() }}" class="font-medium underline underline-offset-2">Site settings</a>.
        @else
            Site settings.
        @endif
    </p>
</div>
