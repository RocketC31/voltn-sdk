<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * Bits of the `flags` mask of an upload (deposit) link (`upload_link` structure).
 */
enum UploadLinkFlag: int
{
    case Password = 1;
    case SmsCode = 2;
    /** The link owner is notified of each deposit. */
    case DepositReceipt = 4;
    /** The depositor receives a proof of their deposits. */
    case RecipientReceipt = 8;

    /**
     * @param list<self> $flags
     */
    public static function mask(array $flags): int
    {
        return array_reduce($flags, static fn (int $mask, self $flag): int => $mask | $flag->value, 0);
    }

    /**
     * @return list<self>
     */
    public static function fromMask(int $mask): array
    {
        return array_values(array_filter(self::cases(), static fn (self $flag): bool => ($mask & $flag->value) !== 0));
    }
}
