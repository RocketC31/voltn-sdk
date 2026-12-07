<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * Reads the `recipients` of a response, given as objects (`{"email": …}`)
 * or as plain strings.
 *
 * @internal
 */
final class RecipientList
{
    private function __construct()
    {
    }

    /**
     * @return list<string>
     */
    public static function emails(mixed $recipients): array
    {
        $emails = [];

        foreach (DtoHelper::arrayOrEmpty($recipients) as $recipient) {
            $email = DtoHelper::nullableString(is_array($recipient) ? ($recipient['email'] ?? null) : $recipient);

            if ($email !== null) {
                $emails[] = $email;
            }
        }

        return $emails;
    }
}
