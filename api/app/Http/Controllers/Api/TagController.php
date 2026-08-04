<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index(Request $request)
    {
        return TagResource::collection(
            $request->user()->tags()->orderBy('nombre')->get()
        );
    }

    public function store(StoreTagRequest $request): TagResource
    {
        return new TagResource($request->user()->tags()->create($request->validated()));
    }

    public function show(Request $request, Tag $tag): TagResource
    {
        return new TagResource($this->ownedTag($request, $tag));
    }

    public function update(UpdateTagRequest $request, Tag $tag): TagResource
    {
        $tag = $this->ownedTag($request, $tag);
        $tag->update($request->validated());

        return new TagResource($tag->refresh());
    }

    public function destroy(Request $request, Tag $tag)
    {
        $tag = $this->ownedTag($request, $tag);
        $tag->tasks()->detach();
        $tag->delete();

        return response()->noContent();
    }

    private function ownedTag(Request $request, Tag $tag): Tag
    {
        return $request->user()->tags()
            ->whereKey($tag->getKey())
            ->firstOrFail();
    }
}
