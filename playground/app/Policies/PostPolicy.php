<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, Post $post): bool
    {
        return $post->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can_manage_posts && $post->user_id === $user->id;
    }

    public function addComment(User $user, Post $post): Response
    {
        return $post->is_featured ? Response::deny(__('Comments are closed for featured posts.')) : Response::allow();
    }

    public function publish(User $user, Post $post): Response
    {
        if (! $this->update($user, $post)) {
            return Response::deny();
        }

        if ($post->is_featured) {
            return Response::deny(__('Unfeature this post before publishing.'));
        }

        return $post->status === 'draft' ? Response::allow() : Response::deny(__('This post is already published.'));
    }

    public function unpublish(User $user, Post $post): bool
    {
        return $this->update($user, $post) && $post->status === 'published';
    }

    public function feature(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }

    public function publishMany(User $user, Post $post): Response
    {
        return $this->publish($user, $post);
    }

    public function createDraft(User $user): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }
}
