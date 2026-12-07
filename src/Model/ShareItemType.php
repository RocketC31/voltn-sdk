<?php

declare(strict_types=1);

namespace RocketC31\Voltn\Model;

/**
 * Kind of item in a share's `roots` (`share_content.entity_type`).
 */
enum ShareItemType: int
{
    case Folder = 0;
    case File = 1;
}
