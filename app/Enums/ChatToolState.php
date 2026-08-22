<?php

namespace App\Enums;

enum ChatToolState: string
{
    case InputAvailable = 'input-available';
    case OutputAvailable = 'output-available';
    case OutputDenied = 'output-denied';
}
