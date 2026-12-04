@props(['waiting', 'canWords'])

{{--
    "Waiting for check" in Site content: the lines an English Editor rewrote, which visitors do not see until the
    English Checker (or the Admin) approves them. Whoever approves sees every one, with Approve and Reject; the
    English Editor sees their own, with Take back. Used inside pages::admin.site, whose methods it calls.
--}}
<div class="stack-s">
    @unless (\App\Support\Site\SiteContent::proposalsReady())
        <x-admin.empty-state icon="warn" title="Not set up on this database yet">
            Its table is missing. Run this once on the server, then reload:
            <div style="margin-top: 10px"><code>php artisan migrate --path=database/cutover/2026_12_04_000001_create_site_content_proposals_table.php --force</code></div>
        </x-admin.empty-state>
    @else
        <p class="muted" style="margin: 0">
            @if ($canWords)
                Words an English Editor rewrote on the public pages. Visitors still read the words they had; approve a change to show it, or reject it to keep the page as it is. You can also do this on the page itself, from “Edit the page”, where they are marked in yellow.
            @else
                Your changes to the words of the public pages, waiting for the English check. Visitors see them once they are approved.
            @endif
        </p>

        @if ($waiting === [])
            <x-admin.empty-state icon="check" title="Nothing waiting">{{ $canWords ? 'No change is waiting for the English check.' : 'None of your changes is waiting for the English check.' }}</x-admin.empty-state>
        @else
            <div class="sc-lines">
                @foreach ($waiting as $row)
                    <article class="sc-line is-changed" wire:key="waiting-{{ $row['key'] }}">
                        <div class="was">
                            <span class="pill p-warn"><i></i>Waiting</span>
                            <a href="{{ $row['url'] }}?sc-edit=1" target="_blank" rel="noopener">{{ $row['page'] }}</a>
                            · {{ $row['by'] }} · {{ $row['when'] }}
                        </div>
                        <div class="was">Visitors read: <q>{{ $row['now'] }}</q></div>
                        <div style="overflow-wrap: anywhere"><b>New words:</b> <q>{{ $row['value'] }}</q></div>
                        <div class="act">
                            @if ($canWords)
                                <button type="button" class="btn btn-p s" wire:click="approveEdit(@js($row['key']))" wire:loading.attr="disabled" wire:target="approveEdit"><x-admin.icon name="check" class="i16" />Approve</button>
                                <button type="button" class="btn btn-g s" wire:click="declineEdit(@js($row['key']))" wire:loading.attr="disabled" wire:target="declineEdit"><x-admin.icon name="out" class="i16" />Reject</button>
                            @elseif ($row['mine'])
                                <button type="button" class="btn btn-g s" wire:click="declineEdit(@js($row['key']))" wire:loading.attr="disabled" wire:target="declineEdit"><x-admin.icon name="out" class="i16" />Take back</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    @endunless
</div>
