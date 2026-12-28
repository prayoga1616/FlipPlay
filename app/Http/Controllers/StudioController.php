<?php

namespace App\Http\Controllers;

use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudioController extends Controller
{
    // GET /api/studio/content  (creator only) — my contents
    public function index(Request $request)
    {
        return response()->json(Content::where('creator_id', $request->user()->id)->get());
    }

    // POST /api/studio/content  (creator only)
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:120',
            'description' => 'nullable|string|max:2000',
        ]);
        $content = Content::create([
            'creator_id'  => $request->user()->id,
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
        ]);
        return response()->json($content, 201);
    }

    // PUT /api/studio/content/{id}  (creator only, own records)
    public function update(Request $request, int $id)
    {
        $content = Content::where('creator_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'title'       => 'sometimes|required|string|max:120',
            'description' => 'nullable|string|max:2000',
        ]);
        $content->update($data);
        return response()->json($content);
    }

    // DELETE /api/studio/content/{id}  (creator only, own records)
    public function destroy(Request $request, int $id)
    {
        $content = Content::where('creator_id', $request->user()->id)->findOrFail($id);
        if ($content->image_path) {
            Storage::disk('public')->delete($content->image_path);
        }
        $content->delete();
        return response()->json(['deleted' => $id]);
    }

    // POST /api/studio/content/{id}/image  (creator only) — upload with type+size validation
    public function uploadImage(Request $request, int $id)
    {
        $content = Content::where('creator_id', $request->user()->id)->findOrFail($id);
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,webp|max:2048',
        ]);
        if ($content->image_path) {
            Storage::disk('public')->delete($content->image_path);
        }
        $path = $request->file('image')->store('contents', 'public');
        $content->update(['image_path' => $path]);
        return response()->json([
            'message'   => 'Image uploaded',
            'image_url' => $content->image_url,
            'content'   => $content,
        ]);
    }
}
