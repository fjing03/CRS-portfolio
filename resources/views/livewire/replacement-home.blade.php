{{-- My Replacements — the merged lecturer page (SDD replacement-merge-one-table).
     One table, one row per class occurrence; the row's status is the newest
     request made for it. The toolbar, the pop-up, the confirm overlay and the
     phone cards are the app's existing pieces (M10), moved here — never a
     second version. --}}

@section('title', 'My Replacements — Class Replacement System')

@section('page-styles')

        /* ───── Seven columns (M4, design §6) ───── */
        /* Fixed layout with a share for EVERY column. `.col-code` used to be
           `width: auto`, which made it the only column without a definite
           width — so it absorbed every spare pixel (704 px at 1920 px wide)
           while the multi-line cells stayed pinned at their hints. Percentages
           keep the grid honest at every viewport: content wraps inside its own
           column instead of taking width from its neighbours. */
        #timetable.data-table { table-layout: fixed; width: 100%; }
        /* 2026-11-11 (user, table widths): the reason column gives up 40% of its
           share and the code column gains 30% + a further 15% — the badge is the
           SHORT kind now ("Public Holiday"), so the narrow column still fits it,
           while the course code + name get the room they kept asking for. The two
           slot columns are the SAME width (the user's second ask) and absorb what
           is left. The seven shares still sum to exactly 100%:
           16 + 10 + 18.9 + 13.2 + 18.9 + 17 + 6 = 100. */
        .col-code { width: 16%; }
        .col-cohort { width: 10%; }
        .col-original { width: 18.9%; white-space: normal; }
        /* `.timetable td` is nowrap (theme.css) and outranks a bare class — the
           two badge columns opt out with an id + class, so a long holiday name
           wraps INSIDE its column instead of overflowing into the next one.
           The id also has to reach the <th>: under `table-layout: fixed` the
           header row is what decides the column widths. */
        #timetable .col-reason { width: 13.2%; vertical-align: middle; white-space: normal; }
        /* same share as .col-original — the user's "both slots the same width" */
        .col-requested { width: 18.9%; white-space: normal; }
        #timetable .col-status { width: 17%; white-space: normal; }
        /* one icon button again (2026-11-04: the eye left, the jump stayed), so the
           column returns to its original 6% and col-reason gets the 4 points back */
        .col-action { width: 6%; text-align: center; }

        /* ───── 2026-11-04 (user): nothing may paint outside its column ─────
           `.timetable td` is `white-space: nowrap` (theme.css) and only the four
           multi-line columns opt out. The two REMAINING text columns inherited
           nowrap, so under `table-layout: fixed` their content was wider than the
           box and painted straight over the next column — measured 68 px of
           overflow in COURSE CODE & NAME at 1280 px wide, 56 px at 1440, and the
           header label itself by 19 px. Both now wrap inside their own column
           (and long unbroken tokens break rather than push), and the header row
           wraps with them. Widths, order and the percentage shares are untouched. */
        #timetable .col-code,
        #timetable .col-cohort,
        #timetable thead th {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .grid-scroll .timetable { min-width: 1280px; }

        /* ───── Urgency bands ───── the .urgency-* colour rules are SHARED now
           (theme.css) because the Request Approval page prints the same
           countdown; this page only supplies the band choice. ───── */

        /* ───── Just-cancelled Chip (ledger feature — its render block is
           switched off below until the TTL prompt lands; the CSS stays) ───── */
        .just-cancelled-chip {
            display: inline-block;
            background: var(--color-error-container);
            color: var(--color-on-error-container);
            padding: 2px 8px;
            border-radius: var(--radius-sm);
            font-size: 10px;
            font-weight: 600;
            margin-left: 6px;
            vertical-align: middle;
            white-space: nowrap;
        }
        .just-cancelled-undo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            margin-left: 4px;
            padding: 0;
            border: 1px solid var(--color-outline);
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--color-on-surface-variant);
            cursor: pointer;
            vertical-align: middle;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .just-cancelled-undo:hover {
            background: var(--color-surface-variant);
            color: var(--color-on-surface);
        }

        /* ───── Responsive card view ───── */
        .replacement-card {
            background: var(--color-surface);
            border: 1px solid var(--color-outline);
            border-radius: var(--radius-md);
            padding: 14px 16px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: background 0.15s, box-shadow 0.15s;
        }
        .replacement-card:hover {
            background: var(--color-surface-variant);
            box-shadow: var(--shadow-sm);
        }
        .replacement-card:active {
            transform: scale(0.99);
        }
        /* ══ the phone card wears the drawing's four-band shape (2026-11-17) ══
           Ported from `ui-prototype/my-replacements.html` (`wrapHomeCard` + its
           `.cl-rc-*` block): head band (code + status), then the labelled ORIGINAL
           band and — when a proposal exists — the REQUESTED band, then a foot band
           (conflict badge + cohorts). The drawing's own comment says it best: "same
           data, same wording, same badges — only the arrangement changes".
           The commit that brought this in is the one that closes survey finding B1:
           before it, a phone card printed no requested slot at all, so a pending
           card never said when the make-up class was being asked for. */
        .cl-rc-head {
            display: flex; align-items: center; gap: 8px;
            padding-bottom: 8px; margin-bottom: 8px;
            border-bottom: 1px solid var(--color-outline-strong);
        }
        .cl-rc-head .rc-code { flex: 1 1 auto; min-width: 0; }
        /* two classes: `.cl-rc-slot` sets `display: grid` and is declared later */
        .cl-rc-slot.cl-rc-slot--empty { display: none; }
        .cl-rc-none { font-size: 12px; line-height: 1.35; color: var(--color-on-surface-variant); }
        /* ≥600: the two bands sit side by side, exactly like the student card */
        @media (min-width: 600px) {
            .replacement-card .cl-rc-slots {
                display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                gap: 0 16px;
            }
            .replacement-card .cl-rc-slot { border-bottom: 0; margin-bottom: 0; padding-bottom: 0; }
            .replacement-card .cl-rc-slot + .cl-rc-slot {
                border-left: 1px solid var(--color-outline-strong);
                padding-left: 16px;
            }
            .replacement-card .cl-rc-slot--empty { display: block; }
        }
        .cl-rc-slot {
            display: grid; grid-template-columns: 72px minmax(0, 1fr);
            column-gap: 8px; align-items: start; padding-bottom: 8px;
            margin-bottom: 8px; border-bottom: 1px solid var(--color-outline-strong);
        }
        .cl-rc-label {
            margin-top: 2px; font-size: 9px; line-height: 1.2;
            letter-spacing: .06em; text-transform: uppercase;
            color: var(--color-on-surface-variant);
        }
        .cl-rc-label .cl-week-pill {
            display: inline-flex; margin-top: 3px; padding: 1px 7px;
            border-radius: var(--radius-pill); background: var(--color-surface-variant);
            color: var(--color-on-surface-variant); text-transform: none;
            letter-spacing: 0; font-size: 9.5px; font-weight: 700; line-height: 1.5;
            white-space: nowrap;
        }
        .cl-rc-grid {
            display: grid; grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            column-gap: 6px; row-gap: 1px; align-items: baseline;
        }
        .cl-rc-date { grid-area: 1 / 1; font-size: 12px; font-weight: 600; line-height: 1.35; }
        .cl-rc-urg { grid-area: 1 / 2; font-size: 9.5px; font-weight: 600; line-height: 1.3; text-align: right; }
        .cl-rc-time { grid-area: 2 / 1; font-size: 11px; line-height: 1.35; }
        .cl-rc-venue { grid-area: 2 / 2; justify-self: end; font-size: 11px; line-height: 1.35; }
        .cl-rc-foot { display: flex; align-items: center; gap: 10px; }
        .cl-rc-foot .badge { flex: 0 0 auto; }
        .cl-rc-cohorts {
            margin-left: auto; font-size: 11px; line-height: 1.25;
            color: var(--color-on-surface-variant); text-align: right;
        }
        /* 320px: the urgency sentence no longer fits its column — let it wrap there
           rather than bleed over the date (390 never wraps) */
        @media (max-width: 360px) { .replacement-card .cl-rc-urg { white-space: normal; } }
        .rc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .rc-code {
            font-size: 14px;
            font-weight: 700;
            color: var(--color-on-surface);
        }
        .rc-body {
            font-size: 12px;
            color: var(--color-on-surface-variant);
            line-height: 1.6;
        }
        .rc-body strong {
            color: var(--color-on-surface);
            font-weight: 600;
        }
        .rc-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid var(--color-outline);
            font-size: 11px;
            color: var(--color-on-surface-variant);
        }
        .rc-footer .badge {
            font-size: 11px;
            padding: 3px 8px;
        }

        @media (max-width: 768px) {
            .grid-wrapper, .pagination-bar { display: none !important; }
            .card-view { display: block; }
            #kbShortcutsBtn { display: none !important; }
        }

@endsection

<div class="lw-page ui-cards-page replacement-countdowns">
    @include('partials.page-data-script', ['payload' => $payload])

        <!-- ─── Page Header ─── -->
        @include('partials.ui-page-header', ['title' => 'My Replacements', 'guideToggle' => true, 'guideModal' => true, 'summaryButton' => true])

        @include('partials.ui-guide-modal', [
            'guideSubtitle' => 'My Replacements',
            'guideContentView' => 'partials.guides.my-replacements',
            'guideHasShortcuts' => true,
        ])

        <!-- ─── Toolbar (moved from My Requests: one filter bar, M17).
               filters-button: the host + placeholder keep the toolbar's seat so
               FiltersPanel can MOVE it into the panel and back — never rebuild it. ─── -->
        <div id="filterToolbarHost" wire:ignore>
            <span class="filters-toolbar-placeholder" hidden></span>
            <div class="toolbar">
                <div class="toolbar-left">
                    <div class="filter-field">
                        <label class="filter-label" for="searchInput">Search</label>
                        <input class="search-input" id="searchInput" placeholder="Search course code, name or cohort..." data-tip="Search by course code, course name or cohort code">
                    </div>
                    <div class="filter-line">
                        <div class="filter-field">
                            <label class="filter-label" for="statusFilter">Status</label>
                            <select class="filter-select" id="statusFilter" data-tip="Request Status">
                                <option value="all">All Request Status</option>
                                {{-- In the page's LADDER order (user ruling 2026-11-26), so the
                                     filter list and the rows tell the same story. --}}
                                <option value="pending">Pending</option>
                                <option value="rejected">Rejected</option>
                                <option value="none">Need to Arrange</option>
                                <option value="approved">Approved</option>
                                {{-- No Cancelled option (2026-11-06): a request its owner cancelled is
                                     DISPLAYED as Need to Arrange, so no row on this page carries that
                                     state any more — the option could only ever match nothing. --}}
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="filter-field filter-field--toggle">
                            <label class="filter-label" for="hideCompleted">Hide COMPLETED</label>
                            <label class="toggle-wrapper" id="completedToggle" data-tip="ON = completed requests are excluded from the list">
                                <input type="checkbox" id="hideCompleted" checked>
                                <span class="toggle-track"><span class="toggle-thumb"></span></span>
                                <span class="toggle-label">Exclude <span class="info-keyword">COMPLETED</span> Status</span>
                            </label>
                        </div>
                    </div>
                    <div class="filter-field">
                        <label class="filter-label" for="weekFilter">Original slot week</label>
                        @include('partials.ui-week-nav', ['prevOnclick' => 'prevWeekFilter()', 'prevTip' => 'Previous week', 'nextOnclick' => 'nextWeekFilter()', 'nextTip' => 'Next week', 'selectId' => 'weekFilter', 'selectOnclick' => 'weekFilterChanged(this.value)', 'selectTip' => 'Pick the Original Class week to display', 'showTodayBtn' => false])
                    </div>
                    <div class="filter-field">
                        <label class="filter-label" for="weekFilterRequested">Requested slot week</label>
                        @include('partials.ui-week-nav', ['prevOnclick' => "prevWeekFilter('weekFilterRequested')", 'prevTip' => 'Previous requested week', 'nextOnclick' => "nextWeekFilter('weekFilterRequested')", 'nextTip' => 'Next requested week', 'selectId' => 'weekFilterRequested', 'selectOnclick' => 'requestedWeekFilterChanged(this.value)', 'selectTip' => 'Show only rows whose requested slot falls in this week', 'showTodayBtn' => false])
                    </div>
                </div>
            </div>
        </div>

        @include('partials.ui-filter-panel', [
            'filtersReset' => true,
            'filtersResetOnclick' => 'resetAllFilters()',
            'filtersCountTip' => 'Classes matching the current filters',
        ])

        <!-- ─── Grid Wrapper ─── -->
        @include('partials.ui-grid-table', ['tableClass' => 'timetable data-table'])

        <!-- ─── Card View (mobile) ─── -->
        <div class="card-view" id="cardView"></div>

        <!-- ─── Pagination ─── -->
        <div class="pagination-bar" id="paginationBar">
            @include('partials.ui-rpp', ['id' => 'rppSelect', 'default' => 10, 'options' => [10, 25, 50, 'all']])
            <span class="pagination-info" id="paginationInfo">Showing 1-10 of 0</span>
            <div class="pagination-controls" id="paginationControls"></div>
        </div>

        <!-- ─── Empty State (above the summary; summary auto-hides when the view is empty) ─── -->
        @include('partials.ui-empty-state', ['title' => 'No classes currently need attention.', 'text' => 'Try adjusting your search or filter criteria.'])

        <!-- ─── Five summary cards (M9) — the values follow the filters ─── -->
        @include('partials.ui-summary-bar', [
            'flipCards' => true,
            'summaryScope' => 'filtered',
            'cards' => [
                ['class' => 'card-conflict', 'valueId' => 'summaryNeeds', 'label' => 'Classes to Arrange',
                    'bullets' => ['Still needs action', 'No request yet', '<strong class="summary-excluded">Needs request</strong>'],
                    'explanation' => 'Your classes that <span class="warn-keyword">still need a replacement arranged</span> and have no request waiting.',
                    'detail' => [
                        'items' => [
                            ['Still needs action', '<span>No replacement is arranged yet.</span>'],
                            ['No request yet', '<span>Nothing is waiting for a PL decision.</span>'],
                            ['Already requested?', '<span>Then it moves to <strong>Pending Requests</strong>,<br>not this card.</span>'],
                        ],
                        'foot' => 'Counts the rows left after your search, status and week filters.',
                    ]],
                ['class' => 'card-duration', 'valueId' => 'summaryHours', 'label' => 'Class Hours to Replace',
                    'bullets' => ['Teaching time', '<strong>30 min</strong> / slot', 'Only class hours'],
                    'explanation' => 'Hours of those classes — the teaching <span class="info-keyword">still waiting to be arranged</span>.',
                    'detail' => [
                        'formula' => [['v' => 'sum of class lengths'], ['op' => '='], ['v' => 'time to replace']],
                        'items' => [
                            ['Adds up duration', '<span>Every unarranged class adds its own<br>length, not one fixed block.</span>'],
                            ['Only class hours', '<span>Breaks, holidays and free slots<br>are never counted.</span>'],
                        ],
                    ]],
                ['class' => 'card-pending', 'valueId' => 'summaryPending', 'label' => 'Pending Requests',
                    'bullets' => ['Awaiting PL', 'Not confirmed', '<strong class="summary-pending">+N</strong> on totals'],
                    'explanation' => 'Your requests <span class="warn-keyword">waiting for approval</span> — no decision yet.',
                    'detail' => [
                        'items' => [
                            ['Awaiting PL', '<span>The request is sent and waits for<br>a programme leader to decide.</span>'],
                            ['Not confirmed', '<span>The class is not yet replaced.</span>'],
                            ['Also in <strong>+N</strong>', '<span>Pending requests are added to<br>the totals as a small <strong>+N</strong>.</span>'],
                        ],
                    ]],
                ['class' => 'card-approved', 'valueId' => 'summaryApproved', 'label' => 'Approved Requests',
                    'bullets' => ['PL approved', 'Confirmed', '<strong class="summary-replacement">Blue</strong> blocks'],
                    'explanation' => 'Your requests the PL has <span class="info-keyword">approved</span> — the replacement is confirmed.',
                    'detail' => [
                        'items' => [
                            ['PL approved', '<span>A programme leader accepted the request.</span>'],
                            ['Replacement confirmed', '<span>The new class time is now official.</span>'],
                            ['Shown in blue', '<span>The replacement block turns blue on the timetable.</span>'],
                        ],
                    ]],
                ['class' => 'card-rejected', 'valueId' => 'summaryRejected', 'label' => 'Rejected Requests',
                    'bullets' => ['PL declined', 'Arrange again', 'Pick another slot'],
                    'explanation' => 'Your requests the PL <span class="warn-keyword">declined</span> — arrange them again or pick another slot.',
                    'detail' => [
                        'items' => [
                            ['PL declined', '<span>The request was not accepted.</span>'],
                            ['Arrange again', '<span>The class returns to <strong>Classes to Arrange</strong>.</span>'],
                            ['Pick another slot', '<span>Choose a different free slot next time.</span>'],
                        ],
                    ]],
            ]
        ])

        <!-- Quick View Modal (M7 — the ONE detail shell; #modalOverlay retires) -->
        <style>
            #quickViewModal .modal-footer {
                justify-content: space-between !important;
                width: 100% !important;
            }
        </style>
        <div class="modal-overlay" id="quickViewModal" onclick="if(event.target===this)hideQuickView()">
            <div class="modal">
                <div class="modal-header">
                    <span class="modal-title" id="qvTitle">Replacement Details</span>
                    <button class="modal-close" onclick="hideQuickView()" data-tip="Close">✕</button>
                </div>
                <div class="modal-body" id="qvBody"></div>
                <div class="modal-footer">
                    <button class="btn-outline" onclick="hideQuickView()">Close</button>
                    <button class="btn-danger" id="cancelRequestBtn" style="display:none"
                            onclick="openCancelConfirm(currentRequestId, currentOccurrenceId)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>
                        Cancel Request
                    </button>
                    {{-- 2026-11-10 (user): the SAME glyph as the ACTION column's
                         primary button and as `#btnReplaceNow` in the Class Details
                         modal — one action, one icon (15px, stroke-width 2). --}}
                    <button class="btn-action" id="qvArrangeBtn" onclick="qvArrange()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                        <span id="qvArrangeLabel">Arrange Replacement</span>
                    </button>
                    {{-- mytimetable-jump-highlight: the SAME jump as the row's icon
                         button (one shared function). Last child = bottom-right; the
                         two buttons above are already hidden for these statuses. --}}
                    <button class="btn-action" id="qvTimetableBtn" style="display:none" onclick="qvGoToTimetable()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <span>Go to My Timetable</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Cancel Confirmation Modal (moved verbatim from My Requests — M10) -->
        <div class="modal-overlay" id="cancelConfirmOverlay" style="display:none">
            <div class="modal" style="max-width:680px">
                <div class="modal-header">
                    <h3 class="modal-title">Cancel Replacement Request?</h3>
                    <button class="modal-close" onclick="closeCancelConfirm()" data-tip="Close">✕</button>
                </div>
                <div class="modal-body" id="cancelConfirmBody">
                    <div class="modal-icon modal-icon--warning" aria-hidden="true">
                        {{-- warning face — the destructive intent reads before the words do --}}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M15.18 16.32A4.49 4.49 0 0 0 12.02 15a4.49 4.49 0 0 0-3.2 1.32" />
                            <path d="M9.38 9.75h.01v.02h-.01z" fill="currentColor" />
                            <path d="M14.63 9.75h.01v.02h-.01z" fill="currentColor" />
                        </svg>
                    </div>
                    <p class="confirm-warning">The <span class="warn-action">original class</span> stays unchanged.</p>
                    {{-- 2026-11-05 (user ruling): ONE irreversible line for every
                         final decision — the shared partial (amber keyword). It
                         replaces the old red sentence so the four modals read
                         identically. --}}
                    @include('partials.ui-irreversible-line')
                    <dl class="cancel-details" id="cancelConfirmDetails"></dl>
                </div>
                <div class="modal-footer">
                    <div class="modal-footer-left">
                        <button class="btn-outline" onclick="closeCancelConfirm()">No, Keep Request</button>
                    </div>
                    <div class="modal-footer-right">
                        <button class="btn-danger" id="confirmCancelAction">Yes, Cancel Request</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

@section('page-scripts')
        /* Own-records scope: this page is the logged-in lecturer's personal
           conflict dashboard — only classes THEY teach are listed/counted.
           A FUNCTION (not a load-time snapshot) so rows the ClassCancellation
           ledger appends at runtime (always own, lecturer set by
           rowFromEvent) are picked up on every rebuild. */
        function myConflictedRows() {
            return MockData.conflictedClasses.filter(function (c) {
                return c.lecturer === MockData.currentUser.name;
            });
        }

        /* ─── The six-state vocabulary is SERVER-built (design §1.6) ─────────
           These three accessors are the ONLY readers of the payload's label /
           tip / short keys. They default to the no-request state, because one
           row source — a class cancelled through the timetable
           (ClassCancellation.applyLedger) — has no request block at all, and a
           missing key must never print `undefined` (S1 at one site). */
        function statusLabelOf(c) {
            return c.requestStatusLabel || 'Need to Arrange';
        }
        function statusShortOf(c) {
            return c.requestStatusShort || 'Need to Arrange';
        }
        function statusTipOf(c) {
            return c.requestStatusTip || 'No request has been made for this class yet \u2014 it still needs arranging.';
        }
        function statusDescOf(c) {
            return c.requestStatusDesc || 'No replacement has been proposed for this class yet.';
        }

        function isHandled(c) {
            return !!c.requestStatus && c.requestStatus !== 'rejected' && c.requestStatus !== 'cancelled';
        }

        /* ── The page's LADDER (user ruling 2026-11-26) ──
           Pending, Rejected, Need to Arrange, Approved, Completed: what needs a
           decision leads, then what needs re-arranging, then what still has no
           request, then what is settled. It is the page's OPENING order, so the
           Status header starts here, and it stays the secondary rule after a header
           click only in the sense that Status brings it back. Mirrored verbatim in
           ReplacementHome::usort — change one, change the other. */
        var LADDER_RANK = { pending: 0, rejected: 1, approved: 3, completed: 4 };
        function ladderRank(c) {
            return c.requestStatus ? (LADDER_RANK[c.requestStatus] === undefined ? 2 : LADDER_RANK[c.requestStatus]) : 2;
        }
        /* the date each group is ABOUT: a pending/approved request is judged by the
           slot it asks for, a rejected or unarranged class by the slot it cannot
           run in. An absent date sorts last so it cannot jump the queue. */
        function ladderDate(c) {
            var rank = ladderRank(c);
            var value = (rank === 0 || rank === 3) ? c.replacementDate : c.date;
            return value || '9999-12-31';
        }

        /* ─── The conflict badge: two classes only (M10/§6) ─── */
        function badgeClass(reason) {
            return reason === 'Public Holiday' ? 'badge-holiday' : 'badge-reason';
        }

        /* 2026-11-11 (user): the badge names ONLY the kind — "Public Holiday" or
           "Class Cancelled" — and the detail moves into the badge's hover tip
           (a holiday's own name, or the cancellation reason). Same rule on the
           student page. The prototype's literal fallback stays for the
           `public_holiday` exception that no calendar row backs. */
        function reasonText(c) {
            return c.conflictReason === 'Public Holiday' ? 'Public Holiday' : 'Class Cancelled';
        }

        /* The new fact the hover carries: the holiday's name, else the reason
           label ("Annual Leave", "Official Event", …). Empty when the row has
           neither — a tip that repeats the badge would teach nothing. */
        function reasonDetail(c) {
            if (c.conflictReason === 'Public Holiday') {
                return c.holidayName || 'Semester holiday';
            }
            return c.conflictReason && c.conflictReason !== 'Class Cancelled' ? c.conflictReason : '';
        }

        /* ─── Cells (design §3.3) ─── */
        function cohortsCell(c) {
            return c.cohorts && c.cohorts.length ? c.cohorts.join('<br>') : '<span class="cell-dash">\u2014</span>';
        }

        function reasonBadge(c) {
            var detail = reasonDetail(c);
            /* 2026-11-17 (P2 phase 2): the 2026-11-11 ruling stands — the cell and the phone card keep
               the SHORT badge and the pop-up keeps the full text, because a badge is not a door (M6)
               and the cell must not grow. What changes is that the detail the hover carried is now in
               the DOM beside it, so assistive tech is not excluded by a ruling about layout. */
            var forReader = detail ? '<span class="sr-only"> \u2014 ' + detail + '</span>' : '';
            return '<span class="badge ' + badgeClass(c.conflictReason) + '"'
                + (detail ? ' data-tip="' + detail.replace(/"/g, '&quot;') + '"' : '')
                + '>' + reasonText(c) + '</span>' + forReader;
        }

        /* 2026-11-11 (user, follow-up ruling): the DETAILS POP-UP prints the badge
           IN FULL — "Public Holiday — Deepavali Holiday (In Lieu)" — because there
           is room and nobody should have to hover inside a pop-up. The table cell
           and the phone card keep the short badge + its hover (one rule per
           surface, deliberately different). */
        function reasonTextFull(c) {
            var detail = reasonDetail(c);
            return detail ? reasonText(c) + ' \u2014 ' + detail : reasonText(c);
        }

        function reasonBadgeFull(c) {
            return '<span class="badge ' + badgeClass(c.conflictReason) + '">' + reasonTextFull(c) + '</span>';
        }

        /* venueLine / durationWords now live in ui-common.js (2026-11-09): the
           student Replacement History prints the same slot block, so the two
           formatters moved to the shared file instead of being copied again. */

        function rangeHours(range) {
            if (!range) return 0;
            var parts = String(range).split(/\s*[\u2013\u2014-]\s*/);
            if (parts.length < 2) return 0;
            var a = parts[0].split(':'), b = parts[1].split(':');
            return (parseInt(b[0], 10) * 60 + parseInt(b[1], 10) - (parseInt(a[0], 10) * 60 + parseInt(a[1], 10))) / 60;
        }

        function formatClassBlock(c) {
            var days = daysLeft(c.date);
            /* 2026-11-07 (user): the countdown gets its OWN line under the date —
               date / urgency / time — so a long label never crowds the date. A
               landed row (approved/completed) keeps the inline em dash: it has no
               countdown to place. */
            var daysText = countdownHidden(c)
                ? ' \u2014'
                : '<br><span class="' + urgencyClass(days) + '">' + daysLeftLabel(days) + '</span>';
            var wn = getWeekNumber(c.date);
            var weekTag = wn ? ' (Week ' + wn + ')' : '';
            return '<div class="cell-class-block">' +
                '<span class="class-day-date">' + dayAbbr(c.day) + ', ' + formatDate(c.date) + weekTag + '</span>' + daysText +
                /* 2026-11-10 (user, "Table Columns"): the duration text — the
                   `(1 hour)` beside the time — is GONE from both slot columns. */
                '<br><span class="class-time">' + to12h(c.timeStart) + ' ~ ' + to12h(c.timeEnd) + '</span>' +
                '<br>' + venueLine(c.venue, null) + '</div>';
        }

        function requestCell(c) {
            if (!c.replacementDate) return '<span class="cell-dash">\u2014</span>';
            var wn = c.replacementWeek;
            var weekTag = wn ? ' (Week ' + wn + ')' : '';
            /* 2026-11-07 (user law): the make-up countdown lives HERE, printed
               beside the date it measures, and only while the request is PENDING
               — that is when "how soon does it start" still matters. An approved
               row keeps the plan's facts only; a rejected/cancelled one has no
               live slot to count to. */
            var daysText = '';
            if (c.requestStatus === 'pending') {
                var days = daysLeft(c.replacementDate);
                daysText = '<br><span class="' + urgencyClass(days) + '">' + daysLeftLabel(days) + '</span>';
            }
            return '<div class="cell-class-block">' +
                '<span class="class-day-date">' + dayAbbr(c.replacementDay) + ', ' + formatDate(c.replacementDate) + weekTag + '</span>' + daysText +
                '<br><span class="class-time">' + DateHelper.format12hRange(c.replacementTime, ' ~ ') + '</span>' +
                '<br>' + venueLine(c.replacementVenue, null) + '</div>';
        }

        /* The badge is NOT a door (M6): a plain span, no anchor, no onclick. */
        function statusCell(c) {
            var key = c.requestStatus || 'none';
            var cls = c.requestStatus ? 'status-' + c.requestStatus : 'badge-outline status-none';
            /* 2026-11-17 (P2 phase 2): same treatment — the badge keeps its shape and its words, and
               the explanation it carried on hover follows it in the DOM. */
            return '<span class="badge ' + cls + '" data-tip="' + String(statusTipOf(c)).replace(/"/g, '&quot;') + '">' +
                statusLabelOf(c) + '</span>' +
                '<span class="sr-only"> \u2014 ' + String(statusTipOf(c)) + '</span>';
        }

        /* 2026-11-10 (user, "UI Update — Action Icon Consistency"): the ACTION
           column's primary button wears EXACTLY the Arrange Replacement glyph of
           `#btnReplaceNow` in the Class Details modal — same viewBox, same 15px,
           same stroke-width 2, same aria-hidden. One action, one icon: the button
           used to draw the circular-arrow "rotate" glyph while the modal drew the
           two-arrow "swap" glyph for the same trip to the arrangement page. */
        var ARRANGE_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>';
        var BAN_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>';
        /* mytimetable-jump-highlight: the calendar family voice (15px, stroke 2.5) */
        var CAL_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';

        function actionCell(c) {
            if (c.requestStatus === 'pending') {
                return '<button type="button" class="btn-icon btn-icon--ghost btn-icon--danger" data-tip="Cancel this request" aria-label="Cancel this request" onclick="event.stopPropagation(); openCancelConfirm(' + c.requestId + ', ' + c.id + ')">' + BAN_SVG + '</button>';
            }
            if (c.requestStatus === 'approved' || c.requestStatus === 'completed') {
                /* ONE button on a landed replacement: the jump (user, 2026-11-04 —
                   the eye is gone; clicking the row still opens the details modal,
                   so nothing is lost). The gate is the REQUEST STATUS the server
                   resolved, never the badge's text. */
                return '<button type="button" class="btn-icon btn-icon--ghost" data-tip="Go to My Timetable" aria-label="Go to My Timetable" onclick="event.stopPropagation(); goToReplacementInTimetable(' + c.requestId + ',' + c.replacementWeek + ')">' + CAL_SVG + '</button>';
            }
            return '<button type="button" class="btn-icon btn-icon--primary" data-tip="Arrange a replacement for this class" aria-label="Arrange a replacement" onclick="event.stopPropagation(); goToReplacementFor(' + JSON.stringify(c.sessionId) + ',' + JSON.stringify(c.week) + ', \'replacement-home\')">' + ARRANGE_SVG + '</button>';
        }

        function statusBadgeForCard(c) {
            var key = c.requestStatus || 'none';
            var cls = c.requestStatus ? 'status-' + c.requestStatus : 'badge-outline status-none';
            return '<span class="badge ' + cls + '" data-tip="' + String(statusTipOf(c)).replace(/"/g, '&quot;') + '">' + statusShortOf(c) + '</span>';
        }

        /* ─── Days / urgency (working days — user law 2026-11-07) ───
           The count is WORKING days (Mon–Fri, minus the semester's holiday rows:
           see workingDaysDiff in ui-common.js). Calendar days are gone: a weekend
           or a holiday no longer inflates the number. */
        function daysLeft(iso) {
            return workingDaysDiff(iso);
        }

        /* The bands (user law 2026-11-07): the past AND today are red, 1–7 working
           days amber, 8+ green. `daysLeft` is signed, so 0 = today. */
        function urgencyClass(days) {
            return urgencyBandClass(days);   // the one band rule, shared with Request Approval
        }

        /* The countdown is hidden only once the class date stops being the thing
           to watch: an approved/completed row shows its make-up date instead
           (the Requested Replacement column carries the countdown for a pending
           request). Rejected/cancelled rows still need arranging — they keep it. */
        function countdownHidden(c) {
            return c.requestStatus === 'approved' || c.requestStatus === 'completed';
        }

        /* ─── State ─── */
        var state = { rpp: 10 };
        const pageState = { currentPage: 1 };
        /* The opening order IS the ladder, so the arrow starts on Status and the
           table's first row equals the payload's first row (the server emits in the
           same order). Any other header is a flat sort; clicking Status returns. */
        let sortState = { field: 'status', dir: 'asc' };
        let currentFiltered = [];
        let currentRequestId = null;
        let currentOccurrenceId = null;
        let pendingCancelId = null;

        /* ─── Filters (M17 + M16's saved key) ─── */
        function saveFilters() {
            localStorage.setItem('mrh-filters', JSON.stringify({
                status: document.getElementById('statusFilter').value,
                search: document.getElementById('searchInput').value,
                week: weekFilterValue('weekFilter'),
                requestedWeek: weekFilterValue('weekFilterRequested'),
                excludeCompleted: document.getElementById('hideCompleted').checked
            }));
        }

        function restoreFilters() {
            var raw = localStorage.getItem('mrh-filters');
            if (!raw) return;
            try {
                var f = JSON.parse(raw);
                /* A filter saved before 2026-11-06 can name the removed `cancelled`
                   option; restoring a value the <select> no longer has would blank
                   it AND match no row. Those rows display as Need to Arrange, so
                   that is where the old choice now lands. */
                if (f.status === 'cancelled') f.status = 'none';
                var status = document.getElementById('statusFilter');
                if (Array.from(status.options).some(function (o) { return o.value === f.status; })) {
                    status.value = f.status;
                }
                if (f.search) document.getElementById('searchInput').value = f.search;
                if (f.week) document.getElementById('weekFilter').value = f.week;
                /* The requested week is a later field: a saved view that predates
                   it (or names a week this build does not list) falls back to
                   ALL WEEKS rather than blanking the select and matching nothing. */
                var reqWeekSel = document.getElementById('weekFilterRequested');
                if (reqWeekSel && f.requestedWeek
                    && Array.prototype.some.call(reqWeekSel.options, function (o) { return o.value === f.requestedWeek; })) {
                    reqWeekSel.value = f.requestedWeek;
                }
                if (typeof f.excludeCompleted === 'boolean') document.getElementById('hideCompleted').checked = f.excludeCompleted;
                FiltersPanel.syncCompletedStatus('hideCompleted', 'status');
            } catch (e) {}
        }

        function completedHidden(c) {
            var box = document.getElementById('hideCompleted');
            return !!box && box.checked && c.requestStatus === 'completed';
        }

        function visibleBaseRows() {
            return myConflictedRows().filter(function (c) { return !completedHidden(c); });
        }

        function renderFilterChips() {
            var container = document.getElementById('filterChips');
            if (!container) return;
            var chips = [];
            var statusChip = FiltersPanel.statusChip();
            if (statusChip) chips.push(statusChip);
            var search = document.getElementById('searchInput').value.trim();
            /* 2026-11-11: an unselected week box is NOT a week (see weekFilterValue) */
            var week = weekFilterValue('weekFilter');
            var excludeCompleted = document.getElementById('hideCompleted').checked;

            if (week !== 'all') {
                var weekLabel = weekFilterLabel('weekFilter') || week;
                chips.push('<span class="filter-chip">Original Slot Week: ' + weekLabel + '<button class="filter-chip-remove" onclick="document.getElementById(\'weekFilter\').value=\'all\';pageState.currentPage=1;saveFilters();buildTable()" data-tip="Remove">&times;</button></span>');
            }
            /* the ADDED requested week (design §4.4): the same chip shape as the
               original week above, so its ✕ removes only itself */
            var reqWeek = weekFilterValue('weekFilterRequested');
            if (reqWeek !== 'all') {
                var reqWeekLabel = weekFilterLabel('weekFilterRequested') || reqWeek;
                chips.push('<span class="filter-chip">Requested Slot Week: ' + reqWeekLabel + '<button class="filter-chip-remove" onclick="document.getElementById(\'weekFilterRequested\').value=\'all\';pageState.currentPage=1;saveFilters();buildTable()" data-tip="Remove">&times;</button></span>');
            }
            if (search) {
                chips.push('<span class="filter-chip">Search: "' + search + '"<button class="filter-chip-remove" onclick="document.getElementById(\'searchInput\').value=\'\';pageState.currentPage=1;saveFilters();buildTable()" data-tip="Remove">&times;</button></span>');
            }
            if (excludeCompleted) {
                chips.push('<span class="filter-chip">Completed hidden<button class="filter-chip-remove" onclick="document.getElementById(\'hideCompleted\').checked=false;pageState.currentPage=1;saveFilters();buildTable()" data-tip="Remove">&times;</button></span>');
            }
            if (chips.length > 0) {
                chips.push('<button type="button" class="filter-chip filter-chip-clear-all" data-tip="Remove every active filter" onclick="clearAllFilters()">Clear all</button>');
            }
            /* No prefix label (design §2.1): the row is named by the button. */
            container.innerHTML = chips.join('');
        }

        /* Reset = the PAGE DEFAULTS (exclusion ON). */
        function resetAllFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = 'all';
            document.getElementById('weekFilter').value = 'all';
            document.getElementById('weekFilterRequested').value = 'all';
            document.getElementById('hideCompleted').checked = true;
            localStorage.removeItem('mrh-filters');
            pageState.currentPage = 1;
            rebuildTable({ render: buildTable, after: function () {
                updateWeekArrowState();
                updateWeekArrowState('weekFilterRequested');
            } });
        }

        /* Clear all = EVERY filter off (exclusion OFF) — the chip bar empties. */
        function clearAllFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = 'all';
            document.getElementById('weekFilter').value = 'all';
            document.getElementById('weekFilterRequested').value = 'all';
            document.getElementById('hideCompleted').checked = false;
            localStorage.removeItem('mrh-filters');
            pageState.currentPage = 1;
            rebuildTable({ render: buildTable, after: function () {
                updateWeekArrowState();
                updateWeekArrowState('weekFilterRequested');
            } });
        }

        /* ─── Table ─── */
        function buildTable() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const compactQuery = query.replace(/\s+/g, '');
            const status = document.getElementById('statusFilter').value;
            const weekVal = weekFilterValue('weekFilter');   /* '' is not a week */
            const reqWeekVal = weekFilterValue('weekFilterRequested');

            let filtered = myConflictedRows().filter(function (c) {
                if (completedHidden(c)) return false;

                var matchesSearch = query === ''
                    || c.code.toLowerCase().includes(query)
                    || c.name.toLowerCase().includes(query)
                    || (c.cohorts || []).some(function (label) {
                        var plain = String(label).toLowerCase();
                        return plain.includes(query) || plain.replace(/\s+/g, '').includes(compactQuery);
                    });

                var matchesStatus = status === 'all'
                    || (status === 'none' ? !c.requestStatus : c.requestStatus === status);
                var matchesWeek = weekVal === 'all' || String(getWeekNumber(c.date)) === weekVal;
                /* A specific requested week hides every row with no arrangement —
                   `Need to Arrange` included (design §4.3). */
                var matchesReqWeek = reqWeekVal === 'all'
                    || (!!c.replacementDate && String(getWeekNumber(c.replacementDate)) === reqWeekVal);

                return matchesSearch && matchesStatus && matchesWeek && matchesReqWeek;
            });

            filtered.sort(function (a, b) {
                /* Status is the LADDER, not an alphabet: groups in the page's own
                   priority order, then the date that group is about, then id. Its
                   direction mirrors the arrow, so a second click hands back the
                   reversed ladder rather than a different shape. */
                if (sortState.field === 'status') {
                    var r = ladderRank(a) - ladderRank(b);
                    if (r !== 0) return sortState.dir === 'asc' ? r : -r;
                    var byLadderDate = compareBy(sortState, ladderDate(a), ladderDate(b));
                    return byLadderDate !== 0 ? byLadderDate : a.id - b.id;
                }

                /* Any other header is a FLAT sort across every status (user ruling
                   2026-11-26): the ladder is the opening order, not a cage. */
                var va, vb;
                if (sortState.field === 'code') {
                    va = a.code; vb = b.code;
                } else if (sortState.field === 'reason') {
                    va = a.conflictReason; vb = b.conflictReason;
                } else if (sortState.field === 'replacementDate') {
                    va = a.replacementDate || '9999'; vb = b.replacementDate || '9999';
                } else {
                    va = a.date; vb = b.date;
                }

                var cmp = compareBy(sortState, va, vb);
                return cmp !== 0 ? cmp : a.id - b.id;
            });

            currentFiltered = filtered;

            const offset = pageState.currentPage > 0 ? (pageState.currentPage - 1) * state.rpp : 0;
            const pageData = filtered.slice(offset, offset + state.rpp);

            const head = document.getElementById('tableHead');
            const body = document.getElementById('tableBody');
            head.innerHTML = '';
            body.innerHTML = '';

            const columns = [
                { label: 'Course', cls: 'col-code', sortable: true, field: 'code', tip: UiLabels.courseTipSubject },
                { label: 'Cohort', cls: 'col-cohort', sortable: false, tip: 'Affected cohorts — not sortable: a multi-cohort row has no single value' },
                { label: 'Original Slot', cls: 'col-original', sortable: true, field: 'date', tip: 'The slot that cannot run as timetabled' },
                { label: 'Conflict Reason', cls: 'col-reason', sortable: true, field: 'reason', tip: 'Why this class cannot run' },
                { label: 'Requested Slot', cls: 'col-requested', sortable: true, field: 'replacementDate', tip: 'The new slot proposed for this class' },
                { label: 'Request Status', cls: 'col-status', sortable: true, field: 'status', tip: 'Where the request stands — the newest request wins' },
                { label: 'Action', cls: 'col-action', sortable: false, tip: 'What you can do with this class' },
            ];

            const tr = document.createElement('tr');
            columns.forEach(function (col) {
                const th = makeSortableHeader(col, sortState, function () {
                    pageState.currentPage = 1;
                    buildTable();
                });
                th.setAttribute('data-label', col.label.replace(/&amp;/g, '&'));
                tr.appendChild(th);
            });
            head.appendChild(tr);

            if (pageData.length === 0) {
                document.getElementById('emptyTitle').textContent = visibleBaseRows().length > 0
                    ? 'No classes match your filters.'
                    : 'No classes currently need attention.';
                document.getElementById('emptyState').style.display = 'flex';
            } else {
                document.getElementById('emptyState').style.display = 'none';
                pageData.forEach(function (c) {
                    const row = document.createElement('tr');
                    /* §3.4/§5.2 — BOTH ids: the occurrence (data-id) and, when
                       there is one, the request (data-request-id). The arrival
                       matcher tries the request id first. */
                    row.dataset.id = c.id;
                    row.dataset.requestId = c.requestId || '';

                    var cells = HtmlBuilder.replacementHomeRow(c, {
                        merged: true,
                        formatClassBlock: formatClassBlock,
                        cohortsCell: cohortsCell,
                        reasonCell: function (row) { return reasonBadge(row); },
                        requestCell: requestCell,
                        statusCell: statusCell,
                        actionCell: actionCell
                    });
                    cells.forEach(function (cell) {
                        const td = document.createElement('td');
                        td.className = cell.cls;
                        td.innerHTML = cell.html;
                        row.appendChild(td);
                    });

                    /* The "Just cancelled" chip + Undo stay switched OFF until
                       the recency rule lands (prompts/pi-prompt-just-cancelled-chip-ttl.md).
                       When restored, the chip appends to children[2] — the
                       Original Class cell, the same index as before the merge. */

                    row.style.cursor = 'pointer';
                    row.addEventListener('click', function () { quickViewByRow(c); });
                    body.appendChild(row);
                });
            }

            paginate({ data: currentFiltered, pageSize: state.rpp, state: pageState, infoId: 'paginationInfo', controlsId: 'paginationControls', render: buildTable });
            updateResultCount({ elId: 'resultCount', data: currentFiltered, total: visibleBaseRows().length, label: 'classes' });
            updateSummary();
            renderCards();
            renderFilterChips();
        }

        function refreshLabel(text) {
            var el = document.getElementById('qvArrangeLabel');
            if (el) el.textContent = text;
        }

        function updateSummary() {
            const filtered = currentFiltered;
            const needs = filtered.filter(function (c) { return !isHandled(c); });
            const hours = needs.reduce(function (sum, c) { return sum + c.duration; }, 0);

            document.getElementById('summaryNeeds').textContent = needs.length;
            document.getElementById('summaryHours').textContent = hours;
            document.getElementById('summaryPending').textContent = filtered.filter(function (c) { return c.requestStatus === 'pending'; }).length;
            document.getElementById('summaryApproved').textContent = filtered.filter(function (c) { return c.requestStatus === 'approved'; }).length;
            document.getElementById('summaryRejected').textContent = filtered.filter(function (c) { return c.requestStatus === 'rejected'; }).length;

            syncSummarySection(filtered.length > 0);
        }

        /* ══ the phone card, ported from the drawing (survey finding B1) ══════
           `ui-prototype/my-replacements.html` carries this as a wrapper around the
           shared `HtmlBuilder.replacementHomeCard`, "wrapped, not edited, so only
           this page changes" — ported 2026-11-17 in the same spirit: this page
           reassigns its OWN card renderer, and no other surface sees it. */
        function shortRange(a, b) {
            var m = /^(\d{1,2}:\d{2})\s*(AM|PM)$/i.exec(a);
            var n = /^(\d{1,2}:\d{2})\s*(AM|PM)$/i.exec(b);
            if (!m || !n) return a + ' \u2013 ' + b;
            return m[2].toUpperCase() === n[2].toUpperCase()
                ? m[1] + '\u2013' + n[1] + ' ' + m[2].toUpperCase()
                : a + ' \u2013 ' + b;
        }

        /* the REQUESTED band, when the row has one — the fact this card used to lose */
        function emptyBand() {
            return '<div class="cl-rc-slot cl-rc-slot--empty">' +
                '<div class="cl-rc-label">Requested</div>' +
                '<div class="cl-rc-grid"><span class="cl-rc-none">Not requested</span></div>' +
              '</div>';
        }

        function requestedBand(c) {
            if (!c.replacementDate) return '';

            var parts = String(c.replacementTime || '').split(/\s*[\u2013\u2014-]\s*/);
            var time = parts.length > 1
                ? shortRange(DateHelper.to12h(parts[0]), DateHelper.to12h(parts[1]))
                : (c.replacementTime || '');
            var pending = c.requestStatus === 'pending';
            var days = pending ? daysLeft(c.replacementDate) : null;
            var day = c.replacementDay ? dayAbbr(c.replacementDay) : '';
            var week = c.replacementWeek || getWeekNumber(c.replacementDate);

            return '<div class="cl-rc-slot cl-rc-slot--requested">' +
                '<div class="cl-rc-label">Requested' +
                  '<span class="cl-week-pill">Week ' + week + '</span></div>' +
                '<div class="cl-rc-grid">' +
                  '<span class="cl-rc-date">' + (day ? day + ', ' : '') +
                    formatDate(c.replacementDate) + '</span>' +
                  (pending
                    ? '<span class="cl-rc-urg ' + urgencyClass(days) + '">' + daysLeftLabel(days) + '</span>'
                    : '<span class="cl-rc-urg"></span>') +
                  '<span class="cl-rc-time">' + time + '</span>' +
                  '<span class="cl-rc-venue">' + (c.replacementVenue || '') + '</span>' +
                '</div>' +
              '</div>';
        }

        function wrapHomeCard() {
            if (window.__clHomeCardWrap) return;
            if (typeof HtmlBuilder === 'undefined' || !HtmlBuilder.replacementHomeCard) return;
            window.__clHomeCardWrap = true;

            HtmlBuilder.replacementHomeCard = function (c, opts) {
                var typeLabel = UiLabels.classType(c.type, 'long');
                var days = opts.daysLeft(c.date);
                var urgencyCls = opts.urgencyClass(days);
                var hideDays = opts.hideCountdown
                    ? opts.hideCountdown(c)
                    : (opts.isHandled && opts.isHandled(c));
                var daysText = hideDays ? '\u2014' : daysLeftLabel(days);
                var statusBadge = opts.statusBadge ? opts.statusBadge(c) : '';
                var reason = opts.reasonText ? opts.reasonText(c) : c.conflictReason;
                var tip = opts.reasonTip ? opts.reasonTip(c) : '';
                var cohorts = Array.isArray(c.cohorts) ? c.cohorts : [];
                var cohortText = cohorts.length > 1 ? cohorts.length + ' cohorts' : cohorts.join(', ');
                var range = shortRange(DateHelper.to12h(c.timeStart), DateHelper.to12h(c.timeEnd));

                return '<div class="cl-rc-head">' +
                    '<span class="rc-code">' + c.code +
                      ' <span class="cell-type-label">(' + typeLabel + ')</span></span>' +
                    statusBadge +
                  '</div>' +
                  '<div class="cl-rc-slots">' +
                    '<div class="cl-rc-slot">' +
                      '<div class="cl-rc-label">Original' +
                        '<span class="cl-week-pill">Week ' + getWeekNumber(c.date) + '</span></div>' +
                      '<div class="cl-rc-grid">' +
                        '<span class="cl-rc-date">' + String(c.day).slice(0, 3) + ', ' +
                          formatDate(c.date) + '</span>' +
                        '<span class="cl-rc-urg ' + urgencyCls + '">' + daysText + '</span>' +
                        '<span class="cl-rc-time">' + range + '</span>' +
                        '<span class="cl-rc-venue">' + c.venue + '</span>' +
                      '</div>' +
                    '</div>' +
                    (requestedBand(c) || emptyBand()) +
                  '</div>' +
                  '<div class="cl-rc-foot">' +
                    '<span class="badge ' + opts.badgeClass(c.conflictReason) + '"' +
                      (tip ? ' data-tip="' + String(tip).replace(/"/g, '&quot;') + '"' : '') +
                    '>' + reason + '</span>' +
                    '<span class="cl-rc-cohorts">' + cohortText + '</span>' +
                  '</div>';
            };
        }

        function renderCards() {
            var container = document.getElementById('cardView');
            if (!container) return;
            container.innerHTML = '';
            currentFiltered.forEach(function (c) {
                var card = document.createElement('div');
                card.className = 'replacement-card';
                /* the row's identity on the phone: the just-cancelled pulse
                   (flashCancelledRow) finds the card by the same request id */
                card.dataset.requestId = c.requestId || '';
                card.setAttribute('role', 'button');
                card.setAttribute('tabindex', '0');
                card.addEventListener('click', function () { quickViewByRow(c); });
                card.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        quickViewByRow(c);
                    }
                });
                card.innerHTML = HtmlBuilder.replacementHomeCard(c, {
                    daysLeft: daysLeft,
                    urgencyClass: urgencyClass,
                    badgeClass: badgeClass,
                    reasonText: reasonText,
                    reasonTip: reasonDetail,   /* the detail rides the phone card too */
                    isHandled: isHandled,
                    hideCountdown: countdownHidden,
                    statusBadge: statusBadgeForCard
                });
                container.appendChild(card);
            });
        }

        function populateWeekDropdown() {
            populateWeekSelect('weekFilter', { includeAll: true, allLabel: 'All Weeks' });
            populateWeekSelect('weekFilterRequested', { includeAll: true, allLabel: 'All Weeks' });
        }

        /* The second week field's own handler — the arrows pass their select id so
           only ITS pair moves (design §4.3). */
        function requestedWeekFilterChanged(value) {
            pageState.currentPage = 1;
            saveFilters();
            buildTable();
            updateWeekArrowState('weekFilterRequested');
        }

        /* BRIDGE PATCH: the handoff carries the occurrence's real identity —
           (class_session_id, week_number) — instead of code+date strings. */
        function goToReplacementWith(sessionId, week) {
            goToReplacementFor(sessionId, week, 'replacement-home');
        }

        /* ─── The detail pop-up (M7/M8) ─── */

        /**
         * 2026-11-11 (user): the Replacement Details pop-up prints its venue as
         * PLAIN text — `B010 — Computer Lab`, the same row Request Details prints.
         * `venueLine()` (the table's reader) keeps its house icon and its muted
         * `.cell-sub` skin; the pop-up does not want either, so it reads the shared
         * wording directly and skips the row when there is no room at all.
         */
        function qvVenue(code, name) {
            if (!code) return null;
            return window.ModalFacts ? ModalFacts.venue(code, name) : (name ? code + ' \u2014 ' + name : code);
        }

        function quickViewByRow(c) {
            if (!c) return;
            currentRequestId = c.requestId || null;
            currentOccurrenceId = c.id;

            var typeLabel = UiLabels.classType(c.type, 'long');
            var tabs = [];

            /* 2026-11-07 (user law): the countdown the table and the phone card
               already print belongs in the pop-up too — beside the date it
               measures, with the same words/colours and the same placement law
               (class date while the row needs you; the make-up date, pending
               only, in its own tab). */
            /* 2026-11-07 (user): the modal reads the countdown in BRACKETS —
               `Date  9 Nov 2026 (1 Working Day Left)` — while the table keeps it
               on its own line. Same words, same colours, one calculation.
               User answer B (same night): an OVERDUE label already carries its own
               brackets ("Overdue (1 Working Day Ago)"), so doubling them read badly;
               that one follows an em dash instead — `6 Nov 2026 — Overdue (…)`. */
            /* 2026-11-17 (task 10, decision 7): the countdown is its OWN row. The words,
               colours and working-day maths are unchanged — only the home moved, out of
               the date row's brackets into `Days Left` under `Day & Date`. The 2026-11-07
               bracket/em-dash placement is superseded for this pop-up. */
            var detailCountdownValue = function (iso) {
                var d = daysLeft(iso);
                return '<span class="' + urgencyClass(d) + '">' + daysLeftLabel(d) + '</span>';
            };
            var origDaysLeft = countdownHidden(c) ? null : detailCountdownValue(c.date);
            var replDaysLeft = (c.replacementDate && c.requestStatus === 'pending')
                ? detailCountdownValue(c.replacementDate)
                : null;

            /* Tab 1 — the class as timetabled. */
            /* 2026-11-10 (user, modal consistency #4): Day & Date and Time & Duration
               are ONE row each — the same wording as the class/slot modals. */
            var origHtml = DetailModal.section('Original Slot Schedule',
                DetailModal.row('Class ID', '#' + c.sessionId, { strong: true }) +
                DetailModal.row('Week', getWeekNumber(c.date) ? 'Week ' + getWeekNumber(c.date) : null) +
                DetailModal.row('Day & Date', ModalFacts.dayDate(c.day, formatDate(c.date)), { strong: true }) +
                (origDaysLeft ? DetailModal.row('Days Left', origDaysLeft) : '') +
                DetailModal.row('Time & Duration', ModalFacts.timeDuration(to12h(c.timeStart), to12h(c.timeEnd), c.duration), { strong: true }) +
                /* the ONE place the room NAME is printed (M7) — plain text, no icon
                   (2026-11-11, user: match the Request Details row) */
                DetailModal.row('Venue', qvVenue(c.venue, c.venueName))
            );
            /* Tab 1 — the requested slot, LEFT-MOST and the tab the pop-up opens
               on (2026-11-07, user brief "Modal Tab Order & Class Type Display":
               the make-up schedule is what the row is about; `DetailModal.render`
               activates index 0, so the order IS the default). Absent when nothing
               is proposed — then Original Slot Schedule leads, as before. */
            if (c.replacementDate) {
                tabs.push({
                    key: 'replacement',
                    label: 'Requested',
                    html: DetailModal.section('Requested Slot Schedule',
                        DetailModal.row('Request ID', '#' + c.requestId, { strong: true }) +
                        DetailModal.row('Week', c.replacementWeek ? 'Week ' + c.replacementWeek : null) +
                        DetailModal.row('Day & Date', ModalFacts.dayDate(c.replacementDay, formatDate(c.replacementDate)), { strong: true }) +
                        (replDaysLeft ? DetailModal.row('Days Left', replDaysLeft) : '') +
                        DetailModal.row('Time & Duration', ModalFacts.timeDuration(
                            DateHelper.to12h((String(c.replacementTime || '').split(/\s*[–—-]\s*/)[0] || '')),
                            DateHelper.to12h((String(c.replacementTime || '').split(/\s*[–—-]\s*/)[1] || '')),
                            rangeHours(c.replacementTime)
                        ), { strong: true }) +
                        DetailModal.row('Venue', qvVenue(c.replacementVenue, c.replacementVenueName))
                    )
                });
            }

            /* Tab 2 — the class as timetabled. */
            tabs.push({ key: 'original', label: 'Original', html: origHtml });

            /* Tab 3 — Class Info (2026-11-17, decision 4): the people the class is for,
               moved out of the strip so the strip can stay one badge-led fact per row. */
            tabs.push({
                key: 'class-info',
                label: 'Class Info',
                html: DetailModal.section('Class Info',
                    DetailModal.row('Cohorts', (c.cohorts || []).join(', ') || '\u2014') +
                    DetailModal.row('Students', window.cohortBreakdown ? window.cohortBreakdown(c) : c.totalStudents)
                )
            });

            /* Tab 4 — the status: badge + ONE sentence + [reason] + [remark]. */
            var statusHtml = '<div class="detail-row"><span class="detail-label">Status</span><span class="detail-value">' +
                statusCell(c) + '</span></div>' +
                DetailModal.row('Status Description', statusDescOf(c)) +
                (c.requestStatus === 'rejected' && c.rejectionReason
                    ? DetailModal.row('Rejection Reason', c.rejectionReason, { strong: true })
                    : '') +
                (c.remarks ? DetailModal.row('Remark', c.remarks) : '');
            tabs.push({
                key: 'status',
                label: 'Status',
                html: DetailModal.section('Status', statusHtml)
            });

            DetailModal.render({
                modalId: 'quickViewModal',
                title: 'Replacement Details',
                /* 2026-11-10 (user ruling B4): one separator — the EM DASH — for every
                   modal subtitle. This one joined the code and the name with a middle
                   dot, so the same subtitle shape read two ways across the four modals. */
                subtitle: c.code + ' \u2014 ' + c.name + ' (' + typeLabel + ')',
                /* The strip is one badge-led fact per row, in the agreed order (decision 3):
                   Status on top, Conflict at the bottom. Cohorts and Students now live in
                   the Class Info tab instead of here. */
                factsHtml:
                    '<span class="df-item"><span class="df-label">Status</span>' + statusCell(c) + '</span>' +
                    /* the pop-up prints the FULL badge (see reasonBadgeFull) */
                    '<span class="df-item df-item--full"><span class="df-label">Conflict</span>' + reasonBadgeFull(c) + '</span>',
                tabs: tabs
            });

            /* Footer gates (§4.1): Cancel only while pending; Arrange hidden when handled. */
            var cancelBtn = document.getElementById('cancelRequestBtn');
            if (cancelBtn) cancelBtn.style.display = c.requestStatus === 'pending' ? 'inline-flex' : 'none';
            var arrangeBtn = document.getElementById('qvArrangeBtn');
            if (arrangeBtn) arrangeBtn.style.display = isHandled(c) ? 'none' : 'inline-flex';
            /* the jump shows for a LANDED replacement only — the request's real
               status, not the badge text */
            var ttBtn = document.getElementById('qvTimetableBtn');
            if (ttBtn) ttBtn.style.display = (c.requestStatus === 'approved' || c.requestStatus === 'completed') ? 'inline-flex' : 'none';
        }

        function quickViewByRowId(occurrenceId) {
            var c = myConflictedRows().find(function (row) { return row.id === occurrenceId; });
            if (c) quickViewByRow(c);
        }

        function qvArrange() {
            var c = myConflictedRows().find(function (row) { return row.id === currentOccurrenceId; });
            if (!c) { hideQuickView(); return; }
            var sid = c.sessionId;
            var week = c.week;
            hideQuickView();
            goToReplacementFor(sid, week, 'replacement-home');
        }

        /* the modal's Go to My Timetable — same shared function as the row button */
        function qvGoToTimetable() {
            var c = myConflictedRows().find(function (row) { return row.id === currentOccurrenceId; });
            if (!c) { hideQuickView(); return; }
            hideQuickView();
            goToReplacementInTimetable(c.requestId, c.replacementWeek);
        }

        function hideQuickView() {
            currentRequestId = null;
            currentOccurrenceId = null;
            DetailModal.close();
        }

        /* ─── Cancel: ONE write path, re-read from the server (§4.4) ─── */
        function openCancelConfirm(requestId, occurrenceId) {
            if (requestId === undefined || requestId === null) return;
            pendingCancelId = requestId;
            currentRequestId = requestId;
            if (occurrenceId !== undefined) currentOccurrenceId = occurrenceId;

            /* the summary is re-read from the CURRENT row set at open time —
               never from a captured object that a previous cancel could stale */
            var c = myConflictedRows().find(function (row) { return Number(row.requestId) === Number(requestId); });
            if (c) {
                currentOccurrenceId = c.id;
                /* the facts the user is about to give up, in reading order:
                   what the class is, who is in it, when it was, when it moves to */
                var origWeek = getWeekNumber(c.date);
                var origWhen = (origWeek ? 'Week ' + origWeek + ', ' : '') + dayAbbr(c.day) + ', ' + formatDate(c.date) +
                    ', ' + to12h(c.timeStart) + ' ~ ' + to12h(c.timeEnd) + (c.venue ? ' @ ' + c.venue : '');
                /* the replacement time arrives as a 24-hour range ('10:00 \u2013 11:00');
                   the original reads 12-hour, so convert — one clock face per modal */
                var propRange = String(c.replacementTime || '').split(/\s*[\u2013-]\s*/);
                var propTime = propRange.length === 2
                    ? to12h(propRange[0]) + ' ~ ' + to12h(propRange[1])
                    : (c.replacementTime || '');
                var propWhen = c.replacementDate
                    ? (c.replacementWeek ? 'Week ' + c.replacementWeek + ', ' : '') + dayAbbr(c.replacementDay) + ', ' +
                      formatDate(c.replacementDate) + (propTime ? ', ' + propTime : '') +
                      (c.replacementVenue ? ' @ ' + c.replacementVenue : '')
                    : '\u2014';
                /* §10.0.2 — the canonical short code, so the modal and the table agree */
                var kindLabel = UiLabels.classType(c.type, 'code');
                var facts = [
                    ['Course', c.code + ' \u2014 ' + c.name + (kindLabel ? ' (' + kindLabel + ')' : '')],
                    ['Cohort', (c.cohorts && c.cohorts.length) ? c.cohorts.join(' & ') : '\u2014'],
                    ['Original Slot Schedule', origWhen],
                    ['Proposed Class Schedule', propWhen],
                ];
                document.getElementById('cancelConfirmDetails').innerHTML = facts.map(function (f) {
                    return '<dt>' + f[0] + '</dt><dd>' + f[1] + '</dd>';
                }).join('');
            }
            document.getElementById('cancelConfirmOverlay').style.display = 'flex';
        }

        function closeCancelConfirm() {
            document.getElementById('cancelConfirmOverlay').style.display = 'none';
        }

        function patchRow(freshRow) {
            if (!freshRow) return;
            var list = MockData.conflictedClasses || [];
            for (var i = 0; i < list.length; i++) {
                if (Number(list[i].id) === Number(freshRow.id)) {
                    list[i] = freshRow;
                    return;
                }
            }
            list.push(freshRow);
        }

        /* ─── The just-cancelled highlight (user 2026-11-06) ───
           After a successful cancel the row pulses in the WARNING tone: it is
           the SAME mechanic as the Earliest-bookable / Today jumps
           (flashRowPulse in ui-common.js — one class, reflow restart, 3 × 0.5 s),
           only the colour differs, so the page speaks one flash language. The
           phone card gets it too — the table is hidden there. Never scrolls:
           the user is already looking at the row they acted on. */
        function flashCancelledRow(requestId) {
            if (!requestId || typeof flashRowPulse !== 'function') return;
            var sel = '[data-request-id="' + requestId + '"]';
            var tr = document.querySelector('#tableBody tr' + sel);
            if (tr) flashRowPulse(tr, 'warning');
            var card = document.querySelector('#cardView .replacement-card' + sel);
            if (card) flashRowPulse(card, 'warning');
        }

        function bindCancelConfirm() {
            var btn = document.getElementById('confirmCancelAction');
            if (!btn) return;
            btn.addEventListener('click', function () {
                /* the double-submit guard: null the id BEFORE the call, and
                   disable the button while the request is in flight */
                if (pendingCancelId === null) return;
                var cancelId = pendingCancelId;
                pendingCancelId = null;
                btn.disabled = true;

                var restore = function () { btn.disabled = false; };

                pageLivewire().call('cancelRequest', cancelId).then(function (result) {
                    restore();
                    var ok = result && result.ok;
                    var row = result ? result.row : null;

                    if (!ok) {
                        closeCancelConfirm();
                        hideQuickView();
                        buildTable();
                        toast.show('This request can no longer be cancelled.', null);
                        return;
                    }

                    patchRow(row);
                    closeCancelConfirm();
                    hideQuickView();
                    pageState.currentPage = 1;
                    buildTable();
                    /* the receipt in the table itself: the row that just became
                       Need to Arrange pulses yellow (one flash, after the rebuild) */
                    flashCancelledRow(cancelId);
                    toast.show('Request #' + cancelId + ' cancelled.', null);
                }).catch(function () {
                    restore();
                    closeCancelConfirm();
                    hideQuickView();
                    toast.show('This request can no longer be cancelled.', null);
                });
            });
        }

        /* ─── Arrival (M16) — ?notif-hl=r<id> [&view=request] ─── */
        function jumpToMyRow(requestId, openRequest) {
            if (!requestId) return;

            var inPayload = (MockData.conflictedClasses || []).find(function (c) {
                return Number(c.requestId) === Number(requestId);
            });

            /* `view=request` opens the modal even when a filter hides the row —
               the lookup is the PAYLOAD, not the DOM (S14.4). */
            if (openRequest && inPayload) {
                quickViewByRow(inPayload);
                return;
            }

            var idx = currentFiltered.findIndex(function (c) { return Number(c.requestId) === Number(requestId); });

            if (idx < 0) {
                /* filters-button (2026-11-15): the requested week is a filter too —
                   without it here, a row hidden ONLY by the new week would be blamed
                   on the completed switch and needlessly untick it (design gap: the
                   frozen design named the other two arrival paths, not this one). */
                var otherFiltersActive = document.getElementById('statusFilter').value !== 'all'
                    || document.getElementById('searchInput').value.trim() !== ''
                    || document.getElementById('weekFilter').value !== 'all'
                    || document.getElementById('weekFilterRequested').value !== 'all';
                var onlyCompletedHidesIt = !!inPayload && inPayload.requestStatus === 'completed'
                    && document.getElementById('hideCompleted').checked
                    && !otherFiltersActive;

                if (!onlyCompletedHidesIt) {
                    toast.show('That request is hidden by your current filters.', null);
                    return;
                }

                document.getElementById('hideCompleted').checked = false;
                saveFilters();
                buildTable();
                idx = currentFiltered.findIndex(function (c) { return Number(c.requestId) === Number(requestId); });
                if (idx < 0) {
                    toast.show('That request is hidden by your current filters.', null);
                    return;
                }
            }

            var page = Math.floor(idx / state.rpp) + 1;
            if (page !== pageState.currentPage) {
                pageState.currentPage = page;
                buildTable();
            }
        }

        /* ─── Arrival — ?new-req=<requestId>[,<id>…] ───
           my-replacements-after-submit (2026-11-05 user): a successful submit
           lands here carrying the id(s) of the request(s) it just created, and
           the new row flashes with the SAME three-pulse highlight as the Today /
           Earliest-bookable jump (no new CSS, no new keyframe). The success toast
           that used to appear is gone — the row itself is the receipt.

           Decisions (user, 2026-11-05):
           · a filter hiding the row is cleared FOR THIS VISIT ONLY — never
             saveFilters(), so the lecturer's saved filters come back next time
             (buildTable() reads the inputs, so setting them is enough; a change
             event would persist them);
           · "Exclude COMPLETED Status" stays ticked — a new request is pending,
             which that filter shows, so it can never be the culprit, and
             un-ticking would only flood the list with completed rows;
           · nothing found = silent. No "hidden by your current filters" toast:
             that message is exactly what this update removes;
           · no fallback selector — flashing the wrong row is worse than none. */
        function jumpToNewRequest(ids) {
            if (!ids || !ids.length) return;
            var findIdx = function (id) {
                return currentFiltered.findIndex(function (c) { return Number(c.requestId) === Number(id); });
            };
            ids.forEach(function (id) {
                var idx = findIdx(id);
                if (idx < 0) {
                    document.getElementById('searchInput').value = '';
                    document.getElementById('statusFilter').value = 'all';
                    document.getElementById('weekFilter').value = 'all';
                    document.getElementById('weekFilterRequested').value = 'all';
                    pageState.currentPage = 1;
                    buildTable();               /* also re-renders the filter chips */
                    updateWeekArrowState();
                    updateWeekArrowState('weekFilterRequested');
                    idx = findIdx(id);
                }
                if (idx < 0) return;            /* silent skip — never flash a guess */
                var page = Math.floor(idx / state.rpp) + 1;
                if (page !== pageState.currentPage) {
                    pageState.currentPage = page;
                    buildTable();
                }
                tryFind('tr[data-request-id="' + id + '"]', 20);
            });
        }

        /* ─── Arrival — ?notif-hl=o<sessionId>&notif-w=<week> ───
           notif-click-behaviour (user, 2026-11-04): a CANCELLED class notice is
           written the moment the class is cancelled — usually before anything is
           submitted — so it carries no request id. Its row on this page is the
           class's own occurrence, matched on sessionId + week (never on the row
           id formula), paged into view and flashed with the shared pulse. */
        function jumpToMyOccurrence(sessionId, week) {
            if (!sessionId || !week) return;
            var find = function (c) {
                return String(c.sessionId) === String(sessionId) && Number(c.week) === Number(week);
            };
            var row = (MockData.conflictedClasses || []).find(find);
            if (!row) return;   /* not this lecturer's class — silent, like the r arm */
            var idx = currentFiltered.findIndex(find);
            if (idx < 0) {
                toast.show('That class is hidden by your current filters.', null);
                return;
            }
            var page = Math.floor(idx / state.rpp) + 1;
            if (page !== pageState.currentPage) {
                pageState.currentPage = page;
                buildTable();
            }
            tryFind('tr[data-id="' + row.id + '"]', 20);
        }

        document.addEventListener('keydown', function (e) {
            var tag = (e.target || {}).tagName || '';
            var isInput = (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT');

            if (e.key === '/' && !isInput) {
                e.preventDefault();
                var s = document.getElementById('searchInput');
                if (s) s.focus();
                return;
            }
            if (e.key === 'Escape') {
                var qvEl = document.getElementById('quickViewModal');
                if (qvEl && qvEl.classList.contains('show')) { hideQuickView(); return; }
                var cc = document.getElementById('cancelConfirmOverlay');
                if (cc && cc.style.display === 'flex') { closeCancelConfirm(); return; }
                clearAllFilters();
                return;
            }
            if (e.key === '?') {
                if (isInput || e.target.isContentEditable || e.ctrlKey || e.metaKey || e.altKey
                    || window.matchMedia('(max-width: 768px)').matches || GuideModal.isOpen()
                    || document.querySelector('.modal-overlay.show, #filtersOverlay:not([hidden])')
                    || document.getElementById('cancelConfirmOverlay').style.display === 'flex') return;

                var guideOpener = document.querySelector('.guide-toggle-icon[aria-controls="guideModal"]');
                if (!guideOpener) return;
                e.preventDefault();
                GuideModal.open(guideOpener, 'shortcuts');
                return;
            }
            if (isInput) return;
            if (e.key === 'ArrowRight') { goNextPage(); }
            if (e.key === 'ArrowLeft') { goPrevPage(); }
        });

        function goNextPage() {
            var totalPages = Math.ceil(currentFiltered.length / state.rpp);
            if (pageState.currentPage < totalPages) {
                pageState.currentPage++;
                buildTable();
            }
        }

        function goPrevPage() {
            if (pageState.currentPage > 1) {
                pageState.currentPage--;
                buildTable();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            /* D6: a home badge arrives as ?notif-hl=r<request_id>. Capture it
               SYNCHRONOUSLY — the shared highlighter strips the param at 150 ms
               and the first render sits behind the skeleton. */
            var hlSearch = new URLSearchParams(location.search);
            var hlRaw = hlSearch.get('notif-hl');
            var hlWeek = hlSearch.get('notif-w');
            var pendingHl = (hlRaw && (hlRaw.charAt(0) === 'r' || hlRaw.charAt(0) === 'o')) ? hlRaw : null;
            var openOnArrival = hlSearch.get('view') === 'request';

            /* my-replacements-after-submit: capture the just-submitted request
               id(s) SYNCHRONOUSLY, then strip the one-shot param immediately so a
               refresh or Back never replays the pulse. */
            var pendingNewReqs = (hlSearch.get('new-req') || '')
                .split(',')
                .map(function (s) { return parseInt(s, 10); })
                .filter(function (n) { return n > 0; });
            if (pendingNewReqs.length) {
                var cleanParams = new URLSearchParams(location.search);
                cleanParams.delete('new-req');
                var cleanQs = cleanParams.toString();
                history.replaceState(null, '', location.pathname + (cleanQs ? '?' + cleanQs : '') + location.hash);
            }

            MockData.conflictedClasses = window.PAGE_DATA.conflictedClasses;
            MockData.semester = window.PAGE_DATA.semester;
            MockData.holidays = window.PAGE_DATA.holidays;
            MockData.currentUser = window.PAGE_DATA.currentUser;
            MockData.mockNow = null; /* real clock — the demo anchor is mock-era only */

            /* class-cancel-db-persist: ui-common's own DOMContentLoaded ran
               applyLedger BEFORE this bridge filled MockData.conflictedClasses
               — a server-bridged entry's retention check saw an empty set and
               was silently dropped. Re-run here, after the swap (idempotent). */
            ClassCancellation.applyLedger();
            initHeaderTooltips();
            document.getElementById('semesterChip').textContent = MockData.semester.chipText;
            populateWeekDropdown();
            restoreFilters();

            /* survey finding B1: the card renderer is reassigned ONCE, before the
               first render, so the skeleton's first paint is already the new shape */
            wrapHomeCard();
            SkeletonLoader.showSummary();
            SkeletonLoader.with(function () {
                buildTable();
                SkeletonLoader.hideSummary();
                if (pendingHl) {
                    if (pendingHl.charAt(0) === 'o') {
                        jumpToMyOccurrence(pendingHl.slice(1), hlWeek);
                    } else {
                        jumpToMyRow(pendingHl.slice(1), openOnArrival);
                    }
                    pendingHl = null;
                }
                if (pendingNewReqs.length) {
                    jumpToNewRequest(pendingNewReqs);
                    pendingNewReqs = [];
                }
            }, document.getElementById('tableBody'), 10, 400);

            updateWeekArrowState();
            initWeekKeyboardShortcuts();

            initRpp({
                selectId: 'rppSelect',
                storageKey: 'rpp-page-size',
                defaultVal: 10,
                onChange: function (size) {
                    state.rpp = size;
                    rebuildTable({ render: buildTable });
                }
            });

            document.getElementById('searchInput').addEventListener('input', function () {
                saveFilters();
                rebuildTable({ render: buildTable });
            });
            document.getElementById('statusFilter').addEventListener('change', function () {
                FiltersPanel.syncCompletedStatus('hideCompleted', 'status');
                saveFilters();
                rebuildTable({ render: buildTable });
            });
            document.getElementById('weekFilter').addEventListener('change', function () {
                saveFilters();
                rebuildTable({ render: buildTable, after: updateWeekArrowState });
            });
            document.getElementById('weekFilterRequested').addEventListener('change', function () {
                saveFilters();
                rebuildTable({ render: buildTable, after: function () {
                    updateWeekArrowState('weekFilterRequested');
                } });
            });
            document.getElementById('hideCompleted').addEventListener('change', function () {
                FiltersPanel.syncCompletedStatus('hideCompleted', 'hide');
                saveFilters();
                pageState.currentPage = 1;
                buildTable();
            });
            /* filters-button: the panel head's Reset carries the inline onclick, so
               the toolbar's old Reset button and its click listener are gone (a null
               here would throw and kill every listener wired after it). */
            FiltersPanel.init();

            document.getElementById('cancelConfirmOverlay').addEventListener('click', function (e) {
                if (e.target === this) closeCancelConfirm();
            });
            bindCancelConfirm();
        });

        /* inline handlers resolve their globals here */
        window.quickViewByRow = quickViewByRow;
        window.quickViewByRowId = quickViewByRowId;
        window.hideQuickView = hideQuickView;
        window.qvArrange = qvArrange;
        window.openCancelConfirm = openCancelConfirm;
        window.closeCancelConfirm = closeCancelConfirm;
        window.clearAllFilters = clearAllFilters;
        window.resetAllFilters = resetAllFilters;
        window.requestedWeekFilterChanged = requestedWeekFilterChanged;
        window.buildTable = buildTable;
        window.saveFilters = saveFilters;
        window.pageState = pageState;
@endsection
