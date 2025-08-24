<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Dashboard;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class DataSyncController extends Controller
{
    /**
     * Fetch all data for the authenticated user.
     */
    public function fetch(Request $request)
    {
        $user = $request->user();

        $data = [
            'dashboards' => $user->dashboards()->get(),
            'blocks' => $user->blocks()->get(),
            'tasks' => $user->tasks()->get(),
            'states' => $user->states()->with('stateful')->get(), // Eager load the parent
        ];

        return response()->json($data);
    }

    /**
     * Save all data for the authenticated user.
     * This uses a "replace" strategy: delete all old data and create new data.
     */
    public function save(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'dashboards' => 'present|array',
            'blocks' => 'present|array',
            'tasks' => 'present|array',
            'states' => 'present|array',
        ]);

        try {
            DB::transaction(function () use ($user, $data) {
                // Delete old data
                $user->states()->delete();
                $user->tasks()->delete();
                $user->blocks()->delete();
                $user->dashboards()->delete();

                $dashboardIdMap = [];
                foreach ($data['dashboards'] as $dashboardData) {
                    $oldId = $dashboardData['id'];
                    $newDashboard = $user->dashboards()->create($dashboardData);
                    $dashboardIdMap[$oldId] = $newDashboard->id;
                }

                $blockIdMap = [];
                foreach ($data['blocks'] as $blockData) {
                    $oldBlockId = $blockData['id'];

                    // Map old dashboard ID to new dashboard ID
                    $oldDashboardId = $blockData['dashboard']; // Frontend field name
                    $blockData['dashboard_id'] = $dashboardIdMap[$oldDashboardId] ?? null;

                    // The 'type' field from the frontend is an object, we store the 'code'
                    if (is_array($blockData['type']) && isset($blockData['type']['code'])) {
                        $blockData['type'] = $blockData['type']['code'];
                    }

                    $newBlock = $user->blocks()->create($blockData);
                    $blockIdMap[$oldBlockId] = $newBlock->id;
                }

                foreach ($data['tasks'] as $taskData) {
                    // Map old block ID to new block ID
                    $oldBlockId = $taskData['block_id']; // Assuming frontend field name
                    $taskData['block_id'] = $blockIdMap[$oldBlockId] ?? null;
                    if ($taskData['block_id']) {
                        $user->tasks()->create($taskData);
                    }
                }

                foreach ($data['states'] as $stateData) {
                    // Assuming 'id' from frontend state is the block id for counters
                    $oldBlockId = $stateData['id'];
                    $newBlockId = $blockIdMap[$oldBlockId] ?? null;

                    if ($newBlockId) {
                        $block = Block::find($newBlockId);
                        if ($block) {
                            $block->states()->create([
                                'user_id' => $user->id,
                                'values' => $stateData['values'] ?? null,
                            ]);
                        }
                    }
                }
            });
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'An error occurred during data sync.', 'error' => $e->getMessage()], 500);
        }

        return response()->json(['message' => 'Data synced successfully.']);
    }
}
