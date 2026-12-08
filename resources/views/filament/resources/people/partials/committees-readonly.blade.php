{{--
    Read-only committee list for a live record.

    The committees repeater below is disabled while the record is live
    (the pending snapshot carries no committees yet), so without this
    list the editor could not even see which committees the person is
    on. Display only — nothing here submits. Links go to the committee
    itself, where memberships are changed while the record is live.
--}}
@if ($committees === [])
    <p class="text-sm text-gray-500">This person is not on any committee.</p>
@else
    <ul class="space-y-2">
        @foreach ($committees as $committee)
            <li class="flex items-baseline justify-between gap-4 text-sm">
                <a href="{{ $committee['url'] }}" class="font-medium underline underline-offset-2">{{ $committee['name'] }}</a>
                <span class="shrink-0 text-gray-500">{{ $committee['role'] }}</span>
            </li>
        @endforeach
    </ul>
@endif
