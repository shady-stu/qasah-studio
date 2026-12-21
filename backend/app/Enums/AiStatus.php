<?php

namespace App\Enums;

enum AiStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Rejected = 'rejected';
}
