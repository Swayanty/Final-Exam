<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Models\Post;
use App\Models\Category;
use App\Models\User;

/**
 * @extends \Illuminate\Routing\Controller
 */
class PostController extends BaseController
{
    public function __construct()
    {
        // Ensure all routes require authentication
        $this->middleware('auth');
    }

    /**
     * Display a listing of posts.
     */
    public function index(): \Illuminate\Contracts\View\View
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user?->isAdmin()) {
            $posts = Post::with(['user', 'category'])
                ->latest()
                ->paginate(10);
        } else {
            $posts = $user?->posts()
                ->with('category')
                ->latest()
                ->paginate(10);
        }

        return view('posts.index', compact('posts'));
    }

    /**
     * Show the form for creating a new post.
     */
    public function create(): \Illuminate\Contracts\View\View
    {
        $categories = Category::all();
        return view('posts.create', compact('categories'));
    }

    /**
     * Store a newly created post in storage.
     */
    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'title'       => 'required|unique:posts,title',
            'category_id' => 'required|exists:categories,id',
            'body'        => 'required',
        ]);

        /** @var int|null $userId */
        $userId = Auth::id();

        Post::create([
            'title'       => $request->title,
            'slug'        => Str::slug($request->title),
            'category_id' => $request->category_id,
            'user_id'     => $userId,
            'body'        => $request->body,
        ]);

        return redirect()->route('posts.index')
            ->with('success', 'Post created successfully.');
    }

    /**
     * Show the form for editing the specified post.
     */
    public function edit(Post $post): \Illuminate\Contracts\View\View
    {
        $this->authorizePost($post);

        $categories = Category::all();

        return view('posts.edit', compact('post', 'categories'));
    }

    /**
     * Update the specified post in storage.
     */
    public function update(Request $request, Post $post): \Illuminate\Http\RedirectResponse
    {
        $this->authorizePost($post);

        $request->validate([
            'title'       => 'required|unique:posts,title,' . $post->id,
            'category_id' => 'required|exists:categories,id',
            'body'        => 'required',
        ]);

        $post->update([
            'title'       => $request->title,
            'slug'        => Str::slug($request->title),
            'category_id' => $request->category_id,
            'body'        => $request->body,
        ]);

        return redirect()->route('posts.index')
            ->with('success', 'Post updated successfully.');
    }

    /**
     * Remove the specified post from storage.
     */
    public function destroy(Post $post): \Illuminate\Http\RedirectResponse
    {
        $this->authorizePost($post);
        $post->delete();

        return redirect()->route('posts.index')
            ->with('success', 'Post deleted successfully.');
    }

    /**
     * Authorize that the current user can modify this post.
     */
    private function authorizePost(Post $post): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!($user?->isAdmin()) && $post->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
        }
    }
}
