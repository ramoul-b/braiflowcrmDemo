<?php

namespace App\Services;

use App\Models\Deal;
use App\Models\Stage;
use Illuminate\Support\Facades\DB;

class DealPositionService
{
    /**
     * Atomically move a deal to a target stage and position, reindexing positions.
     * If $position is null, appends to the end of the target stage.
     */
    public function move(Deal $deal, string $targetStageId, ?int $position = null): Deal
    {
        return DB::transaction(function () use ($deal, $targetStageId, $position) {
            $deal->refresh();

            $currentStageId = (string) $deal->stage_id;
            $currentPos = (int) $deal->position;

            $targetStage = Stage::query()->findOrFail($targetStageId);

            // Normalize position (null means append)
            $position = $position !== null ? max(0, (int) $position) : null;

            if ($currentStageId === $targetStageId) {
                // Move within the same stage
                // Compute bounds
                $count = (int) DB::table('deals')
                    ->where('stage_id', $currentStageId)
                    ->count();

                if ($position === null) {
                    $position = $count - 1; // Append is moving to end; keep current at end
                } else {
                    $position = min($position, max(0, $count - 1));
                }

                if ($position === $currentPos) {
                    // Nothing to do
                    return $deal->fresh();
                }

                if ($position < $currentPos) {
                    // Shift up [position, currentPos-1] by +1
                    DB::table('deals')
                        ->where('stage_id', $currentStageId)
                        ->where('id', '!=', $deal->id)
                        ->whereBetween('position', [$position, $currentPos - 1])
                        ->update(['position' => DB::raw('position + 1')]);
                } else { // $position > $currentPos
                    // Shift down [currentPos+1, position] by -1
                    DB::table('deals')
                        ->where('stage_id', $currentStageId)
                        ->where('id', '!=', $deal->id)
                        ->where('position', '>', $currentPos)
                        ->where('position', '<=', $position)
                        ->update(['position' => DB::raw('position - 1')]);
                }

                $deal->position = $position;
                $deal->save();

                return $deal->fresh();
            }

            // Cross-stage move
            // Remove from old stage: shift down positions > currentPos
            DB::table('deals')
                ->where('stage_id', $currentStageId)
                ->where('id', '!=', $deal->id)
                ->where('position', '>', $currentPos)
                ->update(['position' => DB::raw('position - 1')]);

            // Determine insert position in target stage
            $targetCount = (int) DB::table('deals')
                ->where('stage_id', $targetStageId)
                ->count();

            if ($position === null) {
                $position = $targetCount; // append at end
            } else {
                $position = min($position, $targetCount);
            }

            // Make room in target: shift up positions >= position
            DB::table('deals')
                ->where('stage_id', $targetStageId)
                ->where('position', '>=', $position)
                ->update(['position' => DB::raw('position + 1')]);

            // Update the deal to new stage/pipeline/position
            $deal->stage_id = $targetStageId;
            $deal->pipeline_id = $targetStage->pipeline_id;
            $deal->position = $position;
            $deal->save();

            return $deal->fresh();
        });
    }

    /**
     * Reindex a stage to ensure positions are 0..n-1 (gap-free), atomically.
     */
    public function reindexStage(string $stageId): void
    {
        DB::transaction(function () use ($stageId) {
            $deals = DB::table('deals')
                ->select('id')
                ->where('stage_id', $stageId)
                ->orderBy('position')
                ->orderByDesc('created_at')
                ->lockForUpdate()
                ->get()
                ->pluck('id');

            $i = 0;
            foreach ($deals as $id) {
                DB::table('deals')->where('id', $id)->update(['position' => $i]);
                $i++;
            }
        });
    }
}

