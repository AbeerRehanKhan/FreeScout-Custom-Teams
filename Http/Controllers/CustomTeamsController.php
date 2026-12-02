<?php

namespace Modules\CustomTeams\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\User;
use Modules\CustomTeams\Helpers\TeamHelper;

class CustomTeamsController extends Controller
{
    public function index()
    {
        if (!auth()->user()->isAdmin()) {
            abort(403);
        }

        $teams = TeamHelper::getTeams();
        $users = User::where('status', 1)->orderBy('first_name')->get();

        return view('customteams::index', compact('teams', 'users'));
    }

    public function save(Request $request)
    {
        if (!auth()->user()->isAdmin()) {
            abort(403);
        }

        $ids     = $request->input('team_ids', []);
        $names   = $request->input('team_names', []);
        $members = $request->input('team_users', []);

        $teams = [];
        foreach ($names as $idx => $name) {
            $cleanName = trim($name);
            if ($cleanName === '') {
                continue;
            }

            $teamId = !empty($ids[$idx]) ? $ids[$idx] : 'team_' . uniqid();
            $selectedUsers = isset($members[$idx]) && is_array($members[$idx])
                ? array_values(array_unique(array_map('intval', $members[$idx])))
                : [];

            $teams[] = [
                'id'       => $teamId,
                'name'     => $cleanName,
                'user_ids' => $selectedUsers,
            ];
        }

        TeamHelper::saveTeams($teams);

        \Session::flash('flash_success_floating', __('Teams and members updated successfully.'));
        return redirect()->route('customteams.index');
    }
}
