<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Http\Resources\CommentCollection;
use App\Http\Resources\CommentResource;
use App\Http\Responses\PaginatedResponse;
use App\Http\Responses\SuccessResponse;
use App\Models\Comment;
use App\Models\Film;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Cache;

class CommentController extends Controller
{
    /**
     * List film comments.
     */
    public function index(Film $film): Responsable
    {
        $comments = $film->comments()->with('user')->latest()->orderByDesc('id')->paginate(20);

        return new PaginatedResponse(new CommentCollection($comments)->resource);
    }

    /**
     * Add a film comment.
     */
    public function store(StoreCommentRequest $request, Film $film): Responsable
    {
        $comment = $film->comments()->create([
            ...$request->validated(),
            'user_id' => $this->authenticatedUser($request)->id,
        ]);

        Cache::forget('promo');

        $comment->load('user');

        return new SuccessResponse(new CommentResource($comment)->resolve(), code: 201);
    }

    /**
     * Update a comment.
     */
    public function update(UpdateCommentRequest $request, Comment $comment): Responsable
    {
        $comment->update($request->validated());

        Cache::forget('promo');

        $comment->load('user');

        return new SuccessResponse(new CommentResource($comment)->resolve());
    }

    /**
     * Delete a comment.
     */
    public function destroy(Comment $comment): Responsable
    {
        $comment->delete();

        Cache::forget('promo');

        return new SuccessResponse([]);
    }
}
