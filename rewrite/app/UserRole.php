<?php

namespace App;

enum UserRole: string
{
    case Superadmin = 'superadmin';

    case Admin = 'admin';

    case Designer = 'designer';

    case Client = 'client';
}
