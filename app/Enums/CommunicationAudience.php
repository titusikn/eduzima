<?php

namespace App\Enums;

enum CommunicationAudience: string
{
    case AllParents = 'all_parents';
    case AllTeachers = 'all_teachers';
    case AllStudents = 'all_students';
    case Everyone = 'everyone';
    case SectionParents = 'section_parents';

    public function label(): string
    {
        return match ($this) {
            self::AllParents => 'All parents',
            self::AllTeachers => 'All teachers',
            self::AllStudents => 'All students',
            self::Everyone => 'Everyone (parents, teachers, students)',
            self::SectionParents => 'Parents in selected class arm',
        };
    }
}
