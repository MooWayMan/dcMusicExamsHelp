<?php

namespace App\Support;

/**
 * The yes or no news question every sign-up form asks (NewsQuestion.vue).
 * The server asks for it too, so a form without the question can't be sent.
 * Guarded in NewsQuestionGuardTest.
 */
final class NewsAnswer
{
    public const RULES = ['marketing_consent' => ['required', 'boolean']];

    public const MESSAGES = ['marketing_consent.required' => 'Please choose yes or no to Trinity news.'];
}
