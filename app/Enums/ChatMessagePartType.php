<?php

namespace App\Enums;

enum ChatMessagePartType: string
{
    case Text = 'text';
    case DynamicTool = 'dynamic-tool';
}
