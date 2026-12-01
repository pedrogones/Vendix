<?php

namespace App\Services\Ai;

enum AgentContext: string
{
    case StorefrontShopper = 'storefront_shopper';
    case StoreOperator = 'store_operator';
    case StorefrontTheme = 'storefront_theme';
    case StoryPost = 'story_post';
}
