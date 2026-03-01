<?php

namespace App\Domain\Model;

enum TaskStatus: string 
{
    case TODO = 'TODO';
    case IN_PROGRESS = 'IN_PROGRESS';
    case DONE = 'DONE';
}