<?php

namespace Modules\Events\Enums;

enum EventVisibility: string
{
    case PUBLIC = 'public';
    case COMMUNITY_ONLY = 'community_only';
}
