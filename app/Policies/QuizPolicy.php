<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    /**
     * Solo el anfitrión dueño del quiz puede editarlo o borrarlo.
     */
    public function update(User $user, Quiz $quiz): bool
    {
        return $quiz->user_id === $user->id;
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $quiz->user_id === $user->id;
    }
}
