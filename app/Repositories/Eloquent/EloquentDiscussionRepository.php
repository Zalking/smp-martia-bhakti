<?php

namespace App\Repositories\Eloquent;

use App\Models\Discussion;
use App\Models\DiscussionMessage;
use App\Repositories\Interfaces\DiscussionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentDiscussionRepository implements DiscussionRepositoryInterface
{
    public function findById(string $id): ?Discussion
    {
        return Discussion::with(['user', 'messages.user'])->find($id);
    }

    public function getByClassroomSubject(string $classroomSubjectId): Collection
    {
        return Discussion::with(['user'])
                         ->withCount('messages')
                         ->where('classroom_subject_id', $classroomSubjectId)
                         ->orderByDesc('is_pinned')
                         ->latest()
                         ->get();
    }

    public function create(array $data): Discussion
    {
        return Discussion::create($data);
    }

    public function update(Discussion $discussion, array $data): Discussion
    {
        $discussion->update($data);
        return $discussion->fresh();
    }

    public function delete(Discussion $discussion): bool
    {
        return $discussion->delete();
    }

    public function addMessage(array $data): DiscussionMessage
    {
        return DiscussionMessage::create($data);
    }

    public function getMessages(string $discussionId): Collection
    {
        return DiscussionMessage::with('user')
                                ->where('discussion_id', $discussionId)
                                ->oldest()
                                ->get();
    }
}