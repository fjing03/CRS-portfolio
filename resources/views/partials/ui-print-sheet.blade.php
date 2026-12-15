{{-- ui-print-sheet: the paper's table.

     The paper is its own table, drawn by the same builder as the screen through its
     print flag and its own ids. It is not a restyle of the screen grid, because print
     CSS can only hide things, and the paper prints a whole semester the screen never
     shows.

     It sits after the screen grid so existing selectors still find the screen table,
     and it uses its own classes so page-wide block scans do not count it.

     It stays off screen but laid out, never hidden with `display: none`, because the
     fit pass measures it. Visibility keeps it invisible and unfocusable while still
     measurable.

     The key sits under the table, where a reader checks colours after reading the
     grid. It lists the paper's own states; available is screen only and pending never
     prints.

     When the print set is empty the shared builder hides the table and shows the
     empty panel, so a week whose only blocks are pending prints the truth instead of
     a blank sheet. --}}
@php
    /* The paper key. Three chips, always — `Available` is screen-only (blank paper
       also means held / too soon / holiday) and `Pending` never prints. */
    $printKeyItems = $printKeyItems ?? [
        ['cls' => 'normal', 'label' => 'Normal'],
        ['cls' => 'replacement', 'label' => 'Replacement'],
        ['cls' => 'conflict', 'label' => 'Conflict / Public Holiday'],
    ];
    $printOwnership = $printOwnership ?? false;
@endphp
<div class="ui-print-sheet" id="printSheet" aria-hidden="true">
    <div class="print-grid-wrap">
        <table class="print-table" id="printTimetable">
            <thead id="printTableHead"></thead>
            <tbody id="printTableBody"></tbody>
        </table>
    </div>

    {{-- The key stacks: the chips on one line, the ownership hint hard left on the
         next. As a space-between row the two halves were flung to opposite edges of
         the page and read as unrelated (contract ruling, 2026-11-16). --}}
    <div class="print-key" id="printKey">
        @foreach($printKeyItems as $item)
            <span class="print-key-item"><span class="print-swatch print-{{ $item['cls'] }}"></span>{{ $item['label'] }}</span>
        @endforeach
    </div>
    @if($printOwnership)
        <div class="print-ownership">
            <span class="print-key-item"><span class="print-swatch print-ownership-own" aria-hidden="true"></span>Darker fill = your classes</span>
            <span aria-hidden="true">·</span>
            <span class="print-key-item"><span class="print-swatch print-ownership-other" aria-hidden="true"></span>Lighter fill = others’ classes</span>
        </div>
    @endif

    <div class="print-empty" id="printEmpty">
        <strong id="printEmptyTitle">No classes this week.</strong>
        <span id="printEmptyText"></span>
    </div>
</div>
