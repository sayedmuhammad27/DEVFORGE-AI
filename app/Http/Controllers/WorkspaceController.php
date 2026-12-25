<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceManager;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request, WorkspaceManager $manager): View
    {
        $workspaces = Workspace::query()->with(['agent.department', 'project'])->orderBy('slug')->get();
        $selected = null;
        $files = [];

        if ($id = $request->integer('workspace')) {
            $selected = $workspaces->firstWhere('id', $id);
            if ($selected) {
                $files = $manager->listFiles($selected);
            }
        }

        return view('workspaces.index', compact('workspaces', 'selected', 'files'));
    }
}
