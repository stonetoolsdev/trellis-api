<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskList;
use App\Models\TaskListTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskListTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        $templates = TaskListTemplate::with('items')
            ->where(function ($q) {
                $q->where('is_public', true)
                  ->orWhere('user_id', Auth::id());
            })
            ->orderBy('name')
            ->get();

        return response()->json($templates);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_public' => ['sometimes', 'boolean'],
            'items' => ['sometimes', 'array'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.priority' => ['nullable', 'in:critical,high,medium,low'],
            'items.*.order' => ['sometimes', 'integer'],
        ]);

        $template = TaskListTemplate::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'description' => $request->description,
            'is_public' => $request->input('is_public', false),
        ]);

        if ($request->items) {
            foreach ($request->items as $index => $item) {
                $template->items()->create([
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'priority' => $item['priority'] ?? null,
                    'order' => $item['order'] ?? $index,
                ]);
            }
        }

        return response()->json($template->load('items'), 201);
    }

    public function show(TaskListTemplate $taskListTemplate): JsonResponse
    {
        return response()->json($taskListTemplate->load('items'));
    }

    public function update(Request $request, TaskListTemplate $taskListTemplate): JsonResponse
    {
        $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_public' => ['sometimes', 'boolean'],
            'items' => ['sometimes', 'array'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.priority' => ['nullable', 'in:critical,high,medium,low'],
            'items.*.order' => ['sometimes', 'integer'],
        ]);

        $taskListTemplate->update($request->only(['name', 'description', 'is_public']));

        if ($request->has('items')) {
            $taskListTemplate->items()->delete();
            foreach ($request->items as $index => $item) {
                $taskListTemplate->items()->create([
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'priority' => $item['priority'] ?? null,
                    'order' => $item['order'] ?? $index,
                ]);
            }
        }

        return response()->json($taskListTemplate->load('items'));
    }

    public function destroy(TaskListTemplate $taskListTemplate): JsonResponse
    {
        $taskListTemplate->delete();
        return response()->json(['message' => 'Template deleted successfully']);
    }

    public function apply(Request $request, TaskListTemplate $taskListTemplate): JsonResponse
    {
        $request->validate([
            'context_type' => ['required', 'in:event,project'],
            'context_id' => ['required', 'uuid'],
        ]);

        $taskList = TaskList::create([
            'user_id' => Auth::id(),
            'title' => $taskListTemplate->name,
            'order' => 0,
            $request->context_type . '_id' => $request->context_id,
        ]);

        foreach ($taskListTemplate->items as $item) {
            Task::create([
                'user_id' => Auth::id(),
                'task_list_id' => $taskList->id,
                $request->context_type . '_id' => $request->context_id,
                'title' => $item->title,
                'description' => $item->description,
                'priority' => $item->priority,
                'status' => 'incomplete',
            ]);
        }

        return response()->json($taskList->load('tasks'), 201);
    }
}
