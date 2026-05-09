<?php

namespace App\Repositories\Interfaces;

use App\Models\Discussion;
use App\Models\DiscussionMessage;
use Illuminate\Database\Eloquent\Collection;

interface DiscussionRepositoryInterface
{
    public function findById(string $id): ?Discussion;

    public function getByClassroomSubject(string $classroomSubjectId): Collection;

    public function create(array $data): Discussion;

    public function update(Discussion $discussion, array $data): Discussion;

    public function delete(Discussion $discussion): bool;

    public function addMessage(array $data): DiscussionMessage;

    public function getMessages(string $discussionId): Collection;
}