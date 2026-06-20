<?php

namespace App\Portal\Enums;

enum PortalPermission: string
{
    // Super Admin — platform
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case SystemSettings = 'system.settings';

    // CBT Administrator
    case ManageExams = 'exams.manage';
    case ManageSubjects = 'subjects.manage';
    case ManageQuestions = 'questions.manage';
    case ManagePayments = 'payments.manage';
    case ManagePastQuestions = 'past_questions.manage';
    case ManageStudyGroups = 'study_groups.manage';
    case ModerateCommunity = 'community.moderate';
    case SendBroadcasts = 'broadcasts.send';

    // Student
    case PayForExam = 'billing.pay';
    case TakeExam = 'exams.take';
    case ViewResults = 'results.view';
    case JoinGroups = 'study_groups.join';
    case DownloadMaterials = 'materials.download';
    case ParticipateCommunity = 'community.participate';

    public function label(): string
    {
        return match ($this) {
            self::ManageUsers => 'Manage portal users',
            self::ManageRoles => 'Manage roles',
            self::SystemSettings => 'System settings',
            self::ManageExams => 'Manage exams',
            self::ManageSubjects => 'Manage subjects',
            self::ManageQuestions => 'Manage questions',
            self::ManagePayments => 'Manage payments',
            self::ManagePastQuestions => 'Manage past questions',
            self::ManageStudyGroups => 'Manage study groups',
            self::ModerateCommunity => 'Moderate community',
            self::SendBroadcasts => 'Send broadcast messages',
            self::PayForExam => 'Pay for exams',
            self::TakeExam => 'Take exams',
            self::ViewResults => 'View results',
            self::JoinGroups => 'Join study groups',
            self::DownloadMaterials => 'Download materials',
            self::ParticipateCommunity => 'Participate in community',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::ManageUsers, self::ManageRoles, self::SystemSettings => 'Platform',
            self::ManageExams, self::ManageSubjects, self::ManageQuestions,
            self::ManagePayments, self::ManagePastQuestions, self::ManageStudyGroups,
            self::ModerateCommunity, self::SendBroadcasts => 'Administration',
            default => 'Student',
        };
    }
}
