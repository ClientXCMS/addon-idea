<?php

namespace App\Addons\Idea;

use App\Models\Helpdesk\SupportMessage;

/**
 * Shows the text of an idea with the Markdown and the limits of the ticket messages.
 */
class IdeaText
{
    public static function html(?string $text): string
    {
        return (string) (new SupportMessage(['message' => (string) $text]))->formattedMessage();
    }
}
