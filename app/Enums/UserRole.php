<?php

namespace App\Enums;

enum UserRole: string
{
    case MANAGER = 'manager';
    case EDITOR = 'editor';
    case ADMIN = 'admin';
}
