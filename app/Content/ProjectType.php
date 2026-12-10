<?php

namespace App\Content;

enum ProjectType: string
{
    case Company = 'company';
    case Freelance = 'freelance';
    case Personal = 'personal';

    public function label(): string
    {
        return match ($this) {
            self::Company => '회사',
            self::Freelance => '외주',
            self::Personal => '개인',
        };
    }
}
