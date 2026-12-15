{{-- ui-print-header: the paper's header.

     The parts come from the print preview's design contract, and the sizes live in
     the print section of `theme.css`.

     Layout: title and subtitle on the left, context in the centre, the semester chip
     and the two-part week line on the right, then the three-chip key with the
     ownership hint below it.

     The caller passes the title, subtitle, context, and ownership flag. The page
     fills the three nodes with ids when it builds the sheet, so the paper cannot
     disagree with the screen: the semester, the week count, and the week dates.

     The header sits outside the table, so it prints once. --}}
@php
    $printTitle = $printTitle ?? '';
    $printSub = $printSub ?? '';
    /* the centre owns the identity: a person's name + ID, a cohort code, or
       `<venue code> — <venue name>`. An em dash, spaces either side (never `--`). */
    $printContext = $printContext ?? '';
    /* the paper key moved to ui-print-sheet (under the table, 2026-11-17) */
@endphp

<div class="ui-print-header" id="printHeader" aria-hidden="true">
    <div class="print-head-row">
        <div class="print-head-left">
            @if($printTitle)
                <h1 class="print-title">{{ $printTitle }}</h1>
            @endif
            @if($printSub)
                <p class="print-sub" id="printSub">{{ $printSub }}</p>
            @else
                {{-- a page whose subtitle is decided at runtime (Cohort's faculty) still
                     needs the node, or PrintSheet would have nothing to fill --}}
                <p class="print-sub" id="printSub"></p>
            @endif
        </div>

        <div class="print-head-centre">
            <span class="print-context" id="printContext">{{ $printContext }}</span>
        </div>

        <div class="print-head-right">
            <span class="semester-chip print-semester" id="printSemester"></span>
            <span class="week-line" id="printWeekLine"><span class="week-count" id="printWeekCount"></span><span class="week-dates" id="printWeekDates"></span></span>
        </div>
    </div>

    {{-- The key does NOT live here any more (user, 2026-11-17): it prints UNDER the
         table, as the prototype lays it out — see partials/ui-print-sheet. --}}
</div>
