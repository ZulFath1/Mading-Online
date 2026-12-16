<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function toggle(Request $request, Post $post): RedirectResponse
    {
        $userId = $request->user()->id;

        $existing = Like::where('user_id', $userId)->where('post_id', $post->id)->exists();

        if ($existing) {
            Like::where('user_id', $userId)->where('post_id', $post->id)->delete();
            $msg = 'Suka dibatalkan.';
        } else {
            Like::create([
                'user_id' => $userId,
                'post_id' => $post->id,
                'created_at' => now(),
            ]);
            $msg = 'Anda menyukai postingan ini.';
        }

        return back()->with('status', $msg);
    }
}
