<?php

declare(strict_types=1);

namespace Chatify\Workflows\Reminder;

use Carbon\Carbon;

class ReminderParser
{
    public function parse(string $input): array
    {
        $input = trim($input);
        $lowerInput = strtolower($input);

        /*
         * Rule 1:
         * The message must contain "remind me".
         */
        if (! str_contains($lowerInput, 'remind me')) {
            return [
                'success' => false,
                'message' => 'I only understand reminder requests.',
            ];
        }

        /*
         * Rule 2:
         * Check relative time first.
         *
         * Examples:
         * Remind me to drink water in 5 minutes
         * Remind me to call John in 1 hour
         * Remind me to check email in 2 hours
         */
        if (preg_match(
            '/\bin\s+(\d+)\s*(minute|minutes|min|mins|hour|hours|hr|hrs)\b/i',
            $input,
            $matches
        )) {
            $amount = (int) $matches[1];
            $unit = strtolower($matches[2]);

            if ($amount < 1) {
                return [
                    'success' => false,
                    'message' => 'Please provide a valid reminder duration.',
                ];
            }

            $date = Carbon::now();

            if (in_array(
                $unit,
                ['minute', 'minutes', 'min', 'mins'],
                true
            )) {
                $date->addMinutes($amount);
            } else {
                $date->addHours($amount);
            }

            /*
             * Extract reminder text.
             */
            $body = $input;

            // Remove "remind me to".
            $body = preg_replace(
                '/remind\s+me\s+to/i',
                '',
                $body
            );

            // Remove "remind me".
            $body = preg_replace(
                '/remind\s+me/i',
                '',
                $body
            );

            // Remove "in 5 minutes", "in 1 hour", etc.
            $body = preg_replace(
                '/\bin\s+\d+\s*(minute|minutes|min|mins|hour|hours|hr|hrs)\b/i',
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

        /*
         * Rule 3:
         * Find an absolute time.
         *
         * Examples:
         * at 10 AM
         * at 10:30 AM
         * @ 6 PM
         */
        if (! preg_match(
            '/(?:at|@)\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)/i',
            $input,
            $matches
        )) {
            return [
                'success' => false,
                'message' => 'Please provide a time, for example: 10 AM, or a duration such as 5 minutes.',
            ];
        }

        $hour = (int) $matches[1];
        $minute = isset($matches[2])
            ? (int) $matches[2]
            : 0;

        $period = strtolower($matches[3]);

        if ($hour < 1 || $hour > 12 || $minute < 0 || $minute > 59) {
            return [
                'success' => false,
                'message' => 'Please provide a valid time.',
            ];
        }

        /*
         * Convert 12-hour time to 24-hour time.
         */
        if ($period === 'pm' && $hour < 12) {
            $hour += 12;
        }

        if ($period === 'am' && $hour === 12) {
            $hour = 0;
        }

        /*
         * Default date is today.
         */
        $date = Carbon::now();

        /*
         * Check whether the user said "tomorrow".
         */
        if (str_contains($lowerInput, 'tomorrow')) {
            $date->addDay();
        }

        /*
         * "today" requires no change.
         */
        $date->setTime($hour, $minute, 0);

        /*
         * Extract the actual reminder text.
         */
        $body = $input;

        // Remove "remind me to".
        $body = preg_replace(
            '/remind\s+me\s+to/i',
            '',
            $body
        );

        // Remove "remind me".
        $body = preg_replace(
            '/remind\s+me/i',
            '',
            $body
        );

        // Remove "tomorrow".
        $body = preg_replace(
            '/tomorrow/i',
            '',
            $body
        );

        // Remove "today".
        $body = preg_replace(
            '/today/i',
            '',
            $body
        );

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