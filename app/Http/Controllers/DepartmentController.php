<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->with(['agents.activeTask', 'agents.modelConfig.provider'])
            ->orderBy('sort_order')
            ->get();

        return view('departments.index', compact('departments'));
    }
}
