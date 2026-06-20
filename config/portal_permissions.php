<?php

use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalUserRole;

return [

    /*
    |--------------------------------------------------------------------------
    | Role → permission map (Super Admin bypasses this list in code)
    |--------------------------------------------------------------------------
    */
    'roles' => [
        PortalUserRole::CbtAdministrator->value => [
            PortalPermission::ManageExams->value,
            PortalPermission::ManageSubjects->value,
            PortalPermission::ManageQuestions->value,
            PortalPermission::ManagePayments->value,
            PortalPermission::ManagePastQuestions->value,
            PortalPermission::ManageStudyGroups->value,
            PortalPermission::ModerateCommunity->value,
            PortalPermission::SendBroadcasts->value,
            PortalPermission::ViewResults->value,
        ],

        PortalUserRole::StudentSupport->value => [
            PortalPermission::ManagePayments->value,
            PortalPermission::ModerateCommunity->value,
        ],

        PortalUserRole::Student->value => [
            PortalPermission::PayForExam->value,
            PortalPermission::TakeExam->value,
            PortalPermission::ViewResults->value,
            PortalPermission::JoinGroups->value,
            PortalPermission::DownloadMaterials->value,
            PortalPermission::ParticipateCommunity->value,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Route → required permission (used by middleware & navigation)
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'learn.dashboard' => null,
        'learn.profile' => null,
        'learn.notifications' => null,
        'learn.admin.dashboard' => null,
        'learn.support.dashboard' => null,
        'learn.admin.activity-logs' => PortalPermission::SystemSettings->value,
        'learn.mock-exams' => PortalPermission::TakeExam->value,
        'learn.mock-exams.start' => PortalPermission::TakeExam->value,
        'learn.jamb' => PortalPermission::TakeExam->value,
        'learn.neco' => PortalPermission::TakeExam->value,
        'learn.waec' => PortalPermission::TakeExam->value,
        'learn.past.study' => PortalPermission::TakeExam->value,
        'learn.post-utme' => PortalPermission::TakeExam->value,
        'learn.scholarship' => PortalPermission::TakeExam->value,
        'learn.scholarship.practice' => PortalPermission::TakeExam->value,
        'learn.results' => PortalPermission::ViewResults->value,
        'learn.results.show' => PortalPermission::ViewResults->value,
        'learn.results.pdf' => PortalPermission::ViewResults->value,
        'learn.materials' => PortalPermission::DownloadMaterials->value,
        'learn.community' => PortalPermission::ParticipateCommunity->value,
        'learn.community.show' => PortalPermission::ParticipateCommunity->value,
        'learn.study-groups' => PortalPermission::JoinGroups->value,
        'learn.study-groups.show' => PortalPermission::JoinGroups->value,
        'learn.study-groups.resources.download' => PortalPermission::JoinGroups->value,
        'learn.study-groups.chat.relay' => PortalPermission::JoinGroups->value,
        'learn.billing' => PortalPermission::PayForExam->value,
        'learn.billing.checkout' => PortalPermission::PayForExam->value,
        'learn.billing.checkout.past' => PortalPermission::PayForExam->value,
        'learn.payments' => PortalPermission::PayForExam->value,
        'learn.admin.exams' => PortalPermission::ManageExams->value,
        'learn.admin.categories' => PortalPermission::ManageExams->value,
        'learn.admin.subjects' => PortalPermission::ManageSubjects->value,
        'learn.admin.questions' => PortalPermission::ManageQuestions->value,
        'learn.exam.take' => PortalPermission::TakeExam->value,
        'learn.admin.payments' => PortalPermission::ManagePayments->value,
        'learn.admin.past-questions' => PortalPermission::ManagePastQuestions->value,
        'learn.admin.post-utme-schools' => PortalPermission::ManagePastQuestions->value,
        'learn.admin.post-utme' => PortalPermission::ManagePastQuestions->value,
        'learn.admin.study-groups' => PortalPermission::ManageStudyGroups->value,
        'learn.admin.community' => PortalPermission::ModerateCommunity->value,
        'learn.admin.users' => PortalPermission::ManageUsers->value,
        'learn.admin.broadcasts' => PortalPermission::SendBroadcasts->value,
        'learn.admin.settings' => PortalPermission::SystemSettings->value,
    ],

];
