<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoteController extends Controller
{
  use AuthorizesRequests;
  public function index(Request $request): JsonResponse
  {
    $notes = Note::with(['user', 'event'])
      ->when($request->event_id, fn($q) => $q->where('event_id', $request->event_id))
      ->when($request->standalone, fn($q) => $q->whereNull('event_id'))
      ->latest()
      ->get();

    return response()->json($notes);
  }

  public function store(Request $request): JsonResponse
  {
    $request->validate([
      'title' => ['required', 'string', 'max:255'],
      'body' => ['nullable', 'array'],
      'event_id' => ['nullable', 'exists:events,id'],
    ]);

    $note = Note::create([
      'user_id' => Auth::id(),
      'event_id' => $request->event_id,
      'title' => $request->title,
      'body' => $request->body,
    ]);

    return response()->json($note->load(['user', 'event']), 201);
  }

  public function show(Note $note): JsonResponse
  {
    return response()->json($note->load(['user', 'event']));
  }

  public function update(Request $request, Note $note): JsonResponse
  {
    $request->validate([
      'title' => ['sometimes', 'string', 'max:255'],
      'body' => ['nullable', 'array'],
      'event_id' => ['nullable', 'exists:events,id'],
    ]);

    $note->update($request->only(['title', 'body', 'event_id']));

    return response()->json($note->load(['user', 'event']));
  }

  public function destroy(Note $note): JsonResponse
  {
    $this->authorize('delete', $note);
    $note->delete();
    return response()->json(['message' => 'Note deleted successfully']);
  }
}
