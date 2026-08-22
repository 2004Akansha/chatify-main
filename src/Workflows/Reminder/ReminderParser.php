<?php

declare(strict_types=1);

namespace Chatify\Workflows\Reminder;

use Carbon\Carbon;

class ReminderParser
{
    public function parse(string $input): array
    {
        $input = trim($input);

        // Rule 1:
        // The message must contain "remind me".
        if (! str_contains(strtolower($input), 'remind me')) {
            return [
                'success' => false,
                'message' => 'I only understand reminder requests.',
            ];
        }

        // Rule 2:
        // Find the time, for example:
        // 10 AM
        // 10:30 AM
        // 6 PM
        if (! preg_match(
            '/(?:at|@)\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)/i',
            $input,
            $matches
        )) {
            return [
                'success' => false,
                'message' => 'Please provide a time, for example: 10 AM.',
            ];
        }

        $hour = (int) $matches[1];
        $minute = isset($matches[2]) ? (int) $matches[2] : 0;
        $period = strtolower($matches[3]);

        // Convert 12-hour time to 24-hour time.
        if ($period === 'pm' && $hour < 12) {
            $hour += 12;
        }

        if ($period === 'am' && $hour === 12) {
            $hour = 0;
        }

        // Default date is today.
        $date = Carbon::now();

        // Rule 3:
        // Check whether the user said "tomorrow".
        if (str_contains(strtolower($input), 'tomorrow')) {
            $date->addDay();
        }

        // "today" requires no change because today is the default.
        $date->setTime($hour, $minute, 0);

        // Extract the actual reminder text.
        $body = $input;

        // Remove "remind me to".
        $body = preg_replace('/remind me to/i', '', $body);

        // Remove "remind me".
        $body = preg_replace('/remind me/i', '', $body);

        // Remove "tomorrow".
        $body = preg_replace('/tomorrow/i', '', $body);

        // Remove "today".
        $body = preg_replace('/today/i', '', $body);

        // Remove "at 10 AM" or similar.
        $body = preg_replace(
            '/(?:at|@)\s*\d{1,2}(?::\d{2})?\s*(am|pm)/i',
            '',
            $body
        );

        $body = trim($body);

        if (empty($body)) {
            return [
                'success' => false,
                'message' => 'Please tell me what you want to be reminded about.',
            ];
        }

        return [
            'success' => true,
            'body' => $body,
            'remind_at' => $date,
        ];
    }
}