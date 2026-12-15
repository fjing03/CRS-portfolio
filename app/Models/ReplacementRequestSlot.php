<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One reserved slot belonging to a request. Rows are created when the slots are
 * reserved and deleted when they are released, so they describe a live
 * reservation only; the history stays in the audit log and on the request.
 * `time_slot_id` is unique, so a slot belongs to at most one request at a time.
 *
 * @property int $replacement_request_id
 * @property int $time_slot_id
 */
#[Fillable(['replacement_request_id', 'time_slot_id'])]
final class ReplacementRequestSlot extends Model
{
    /** @return BelongsTo<ReplacementRequest, $this> */
    public function replacementRequest(): BelongsTo
    {
        return $this->belongsTo(ReplacementRequest::class);
    }

    /** @return BelongsTo<TimeSlot, $this> */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }
}
