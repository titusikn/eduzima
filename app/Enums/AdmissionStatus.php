<?php

namespace App\Enums;

enum AdmissionStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case ExamScheduled = 'exam_scheduled';
    case InterviewScheduled = 'interview_scheduled';
    case Waitlisted = 'waitlisted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under Review',
            self::ExamScheduled => 'Exam Scheduled',
            self::InterviewScheduled => 'Interview Scheduled',
            self::Waitlisted => 'Waitlisted',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'amber',
            self::UnderReview => 'blue',
            self::ExamScheduled => 'violet',
            self::InterviewScheduled => 'indigo',
            self::Waitlisted => 'slate',
            self::Approved => 'emerald',
            self::Rejected => 'rose',
        };
    }

    public static function workflowOptions(): array
    {
        return [
            self::Submitted,
            self::UnderReview,
            self::ExamScheduled,
            self::InterviewScheduled,
            self::Waitlisted,
            self::Approved,
            self::Rejected,
        ];
    }

    /** Statuses still awaiting a final decision (shown as "pending" on dashboard). */
    public static function pendingReview(): array
    {
        return [
            self::Submitted,
            self::UnderReview,
            self::ExamScheduled,
            self::InterviewScheduled,
            self::Waitlisted,
        ];
    }
}
