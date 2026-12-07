<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * Bits of the `flags` mask of a share link (`share` structure).
 */
enum ShareFlag: int
{
    case DownloadOnly = 1;
    case PreviewOnly = 2;
    case PreviewAndDownload = 4;
    /** Requires preview and download to be enabled too. */
    case Edit = 8;
    case Password = 16;
    case SmsCode = 32;
    case DownloadReceipt = 64;
    case SingleDownload = 128;
    /** Only the share's recipients may open it, with a one-time code sent by email. */
    case EmailCode = 512;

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
