<?php

use App\Http\Controllers\NotificationReadController;
use App\Livewire\CohortTimetable;
use App\Livewire\MyTimetable;
use App\Livewire\StudentMyTimetable;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/* A signed-in user must never see a login page again, so the guest middleware
   sends them to their role's page. The target comes from App\Support\DefaultPage. */
Route::get('/login/student', function () {
    return view('auth.login-student');
})->middleware('guest')->name('login.student');

Route::get('/login/staff', function () {
    return view('auth.login-staff');
})->middleware('guest')->name('login.staff');

/*
|--------------------------------------------------------------------------
| UI pages
|--------------------------------------------------------------------------
|
| One branch decides: when the mock fallback is off and the Livewire component
| exists, the route serves the component; otherwise it serves the original
| template. The middleware is the same either way, with authentication first, so
| a guest gets the login redirect before any role check.
|
*/

$uiPages = [
    '/my-timetable-ui' => [
        'component' => MyTimetable::class,
        'legacy' => 'ui-design-templates.MyTimetable-UI-design-template',
        'nav' => 'my-timetable',
        'mw' => ['auth', 'role:lecturer'],
    ],
    '/student-timetable' => [
        'component' => CohortTimetable::class,
        'legacy' => 'ui-design-templates.CohortTimetable-UI-design-template',
        'nav' => 'cohort-timetables',
        'mw' => ['auth', 'role:lecturer'],
    ],
    '/student-my-timetable-ui' => [
        'component' => StudentMyTimetable::class,
        'legacy' => 'ui-design-templates.student-my-timetable-UI-design-template',
        'nav' => 'my-timetable',
        'mw' => ['auth', 'role:student'],
    ],
    /* The page lists every conflicted class in the student's cohort and where each
       replacement stands, so it reads as Class Replacements rather than a history.
       The old address still works, because a bookmark may hold it. */
    '/student-class-replacements' => [
        'component' => 'App\Livewire\ReplacementHistory',
        'legacy' => 'ui-design-templates.replacement-history-UI-design-template',
        'nav' => 'replacement-history',
        'mw' => ['auth', 'role:student'],
    ],
    '/replacement-history-ui' => [
        'component' => 'App\Livewire\ReplacementHistory',
        'legacy' => 'ui-design-templates.replacement-history-UI-design-template',
        'nav' => 'replacement-history',
        'mw' => ['auth', 'role:student'],
    ],
    /* replacement-merge-one-table (M2, 2026-11-04): ONE component, THREE
       addresses — never redirects, so `?notif-hl=`, `?blocked=` and any other
       query string survives an arrival. The canonical is /my-replacements; the
       two old URLs stay because stored notification links, the post-submit
       redirect and the bell's jump still point at them. */
    '/my-replacements' => [
        'component' => 'App\Livewire\ReplacementHome',
        'legacy' => 'ui-design-templates.replacement-home-UI-design-template',
        'nav' => 'replacement-arrangement',
        'mw' => ['auth', 'role:lecturer'],
    ],
    '/replacement-home-ui' => [
        'component' => 'App\Livewire\ReplacementHome',
        'legacy' => 'ui-design-templates.replacement-home-UI-design-template',
        'nav' => 'replacement-arrangement',
        'mw' => ['auth', 'role:lecturer'],
    ],
    '/replacement-arrangement' => [
        'component' => 'App\Livewire\ReplacementArrangement',
        'legacy' => 'ui-design-templates.replacement-arrangement-UIdesign-template',
        'nav' => 'replacement-arrangement',
        'mw' => ['auth', 'role:lecturer'],
    ],
    /* the alias keeps its own nav key (M3: harmless, deliberately not "fixed") */
    '/my-request-history-ui' => [
        'component' => 'App\Livewire\ReplacementHome',
        'legacy' => 'ui-design-templates.replacement-home-UI-design-template',
        'nav' => 'replacement-history',
        'mw' => ['auth', 'role:lecturer'],
    ],
    '/venue-timetable-ui' => [
        'component' => 'App\Livewire\VenueTimetable',
        'legacy' => 'ui-design-templates.venue-timetable-UI-design-template',
        'nav' => 'venue-timetable',
        'mw' => ['auth', 'role:lecturer'],
    ],
    '/request-approval-ui' => [
        'component' => 'App\Livewire\RequestApproval',
        'legacy' => 'ui-design-templates.request-approval-UI-design-template',
        'nav' => 'request-approval',
        'mw' => ['auth', 'pl'],
    ],
];

// Keep existing bookmarks and their query strings on the same lecturer-only page.
$uiPages['/cohort-timetable'] = $uiPages['/student-timetable'];

foreach ($uiPages as $uri => $page) {
    $useComponent = ! config('app.mock_fallback') && class_exists($page['component']);

    $action = $useComponent
        ? $page['component']
        : fn () => view($page['legacy'], ['activeNav' => $page['nav']]);

    Route::get($uri, $action)->middleware($page['mw']);
}

/* 2026-10-13 rename: keep old bookmarks/notes working — temporary safety
   redirect, removable in a later cleanup once nothing references the -ui URL */
Route::redirect('/cohort-timetable-ui', '/student-timetable');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    /* The mark-read endpoints. The click posts before the browser follows the link,
       so a navigation cannot cancel the write. Scoped to the signed-in user, and safe
       to repeat. */
    Route::post('notifications/read', [NotificationReadController::class, 'read'])->name('notifications.read');
    /* 2026-10-29: POST /notifications/read-all DELETED — the user's Option A
       ruling. The mark-all is the island's wire:click="markAll" (instant
       badge/list zeroing); nothing ever called the endpoint. The row-click
       durable POST above stays EXACTLY as is (the D4 law). */
});
