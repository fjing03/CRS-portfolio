{{--
    The Print dialog.

    A dialog exists because the paper can print this week or the whole semester, and
    those two settings belong to printing alone rather than to the page toolbar. The
    Normal Class switch moved here from the week row, which also gives the phone week
    row its width back.

    It uses the same modal families as the detail pop-ups, theme tokens only, and no
    new dependency. The overlay also carries a print-only class that the print
    stylesheet hides, because every print happens with the dialog open.

    Nothing prints by itself. The header's printer button opens the dialog, and only
    the dialog's Print button calls print.
--}}
<div class="modal-overlay print-modal-overlay" id="printModal" role="dialog" aria-modal="true" aria-labelledby="printModalTitle" style="display:none">
    <div class="modal modal--print">
        <div class="modal-header">
            <h2 class="modal-title" id="printModalTitle">Print timetable<span class="modal-subtitle" id="printModalSub"></span></h2>
        </div>
        <div class="modal-body">
            <div class="print-modal__field">
                <label class="print-modal__label" for="printWeekSelect">Week</label>
                <select class="filter-select print-modal__select" id="printWeekSelect">
                    <option value="all">All Weeks (Whole Semester)</option>
                </select>
            </div>

            {{-- The switch: applies to ONE week. For All Weeks the paper is always the
                 normal view, so the control is DISABLED and reads ON — a state the
                 reader can see, not a silent override (user ruling 2026-11-16: B&C,
                 disable the switch only).

                 It is the HOUSE toggle (amendment 2, 2026-11-16): the same
                 .toggle-wrapper / .toggle-track / .toggle-thumb / .toggle-label the
                 replacement pages' filter bar and the notification rows use, with its
                 label visible beside the track as those rows show it. There is no
                 private `print-modal__switch` component any more, and no caption above
                 it: the filter bar hides .toggle-label and lets a 10px uppercase
                 `filter-label` carry the words, which is that panel's voice, not this
                 dialog's. --}}
            <div class="print-modal__field print-modal__field--switch">
                {{-- the tip names what prints in the CURRENT state; PrintSheet._syncSwitchTip
                     rewrites it when the week or the switch changes and keeps this OFF text
                     as the resting value --}}
                <label class="toggle-wrapper" id="printNormalSwitch"
                       data-tip="Prints: Normal · Replacement · Conflict / Public Holiday&#10;Cancelled and pending classes are never printed">
                    <input type="checkbox" id="printNormalToggle" aria-label="Show normal class only" aria-describedby="printNormalHint">
                    <span class="toggle-track"><span class="toggle-thumb"></span></span>
                    <span class="toggle-label">Show normal class only</span>
                </label>
                <p class="print-modal__hint" id="printNormalHint">All Weeks prints normal classes only.</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-outline" id="printModalCancel">Cancel</button>
            <button type="button" class="btn-action" id="printModalPrint">Print</button>
        </div>
    </div>
</div>
