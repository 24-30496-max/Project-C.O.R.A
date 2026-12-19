{{-- Connection banners. Updated live by dashboard.js. Expects $snapshot. --}}
@php($dev = $snapshot['device'])
<div id="conn" class="banner @if (! $dev['exists'] || ! $dev['online']) banner-offline @endif" role="status">
    @if (! $dev['exists'])
        No controller has connected yet.
    @elseif (! $dev['online'])
        Controller offline. Values below are the last known ones.
    @else
        Controller online.
    @endif
</div>
<div id="sim" class="banner banner-sim" @if (! ($dev['exists'] && $dev['is_simulator'])) hidden @endif>
    <strong>Test feed active.</strong> These readings come from the automated test feed, not the greenhouse controller.
</div>
<div id="locked" class="banner banner-locked" role="alert" @if (! $dev['emergency_locked']) hidden @endif>
    <strong>Emergency stop is engaged.</strong> All equipment is off and the mesh cover is closed. An Owner/Admin can unlock it on the Equipment page.
</div>
