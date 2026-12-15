{{-- Notifications panel: the overlay and dialog shell.

    The shell stays static. The island inside renders the whole panel body on the
    server from one unread count: heading pill, mark-all visibility, filter, list,
    and the caught-up message. It polls only while open, so a closed panel idles
    while the bell keeps its count. Marking a row read still posts to the server, and
    rows are real links. --}}
<div class="notif-overlay" id="notifOverlay"></div>

<div class="notif-panel" id="notifPanel" role="dialog" aria-label="Notifications">
    @livewire(NavNotifications::class, ['island' => 'panel', 'pageKey' => $pageKey ?? ''], key('notif-panel'))
</div>
