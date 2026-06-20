<?php



namespace App\Portal\Support;



use App\Portal\Enums\PortalUserRole;

use App\Portal\Models\PortalUser;

use App\Portal\Services\PortalAuthorizationService;



class PortalNavigation

{

    /**

     * @return list<array{route: string, label: string, icon: string, section?: string}>

     */

    public static function items(?PortalUser $user): array

    {

        if (! $user) {

            return [];

        }



        $auth = app(PortalAuthorizationService::class);



        if ($user->role === PortalUserRole::StudentSupport) {

            return self::filter($auth, $user, [

                ['route' => 'learn.support.dashboard', 'label' => 'Support home', 'icon' => self::ICON_DASHBOARD, 'section' => 'Support'],

                ['route' => 'learn.admin.payments', 'label' => 'Payments', 'icon' => self::ICON_PAYMENT, 'section' => 'Support'],

                ['route' => 'learn.admin.community', 'label' => 'Moderation', 'icon' => self::ICON_CHAT, 'section' => 'Support'],

                ['route' => 'learn.dashboard', 'label' => 'Student view', 'icon' => self::ICON_STUDENT, 'section' => 'Preview'],

                ['route' => 'learn.notifications', 'label' => 'Notifications', 'icon' => self::ICON_BELL],

                ['route' => 'learn.profile', 'label' => 'My profile', 'icon' => 'user-circle', 'section' => 'Account'],

            ]);

        }



        if ($user->role->isStaff()) {

            return self::filter($auth, $user, [

                ['route' => 'learn.admin.dashboard', 'label' => 'Admin home', 'icon' => self::ICON_DASHBOARD, 'section' => 'Administration'],

                ['route' => 'learn.admin.categories', 'label' => 'Categories', 'icon' => self::ICON_BOOK, 'section' => 'Content'],

                ['route' => 'learn.admin.exams', 'label' => 'Exams', 'icon' => self::ICON_EXAM, 'section' => 'Content'],

                ['route' => 'learn.admin.subjects', 'label' => 'Subjects', 'icon' => self::ICON_BOOK, 'section' => 'Content'],

                ['route' => 'learn.admin.questions', 'label' => 'Questions', 'icon' => self::ICON_QUESTION, 'section' => 'Content'],

                ['route' => 'learn.admin.post-utme-schools', 'label' => 'Post-UTME schools', 'icon' => self::ICON_PAST, 'section' => 'Content'],

                ['route' => 'learn.admin.post-utme', 'label' => 'Post-UTME', 'icon' => self::ICON_PAST, 'section' => 'Content'],

                ['route' => 'learn.admin.past-questions', 'label' => 'Past questions', 'icon' => self::ICON_PAST, 'section' => 'Content', 'deprecated' => true],

                ['route' => 'learn.admin.payments', 'label' => 'Payments', 'icon' => self::ICON_PAYMENT, 'section' => 'Commerce'],

                ['route' => 'learn.admin.study-groups', 'label' => 'Study groups', 'icon' => self::ICON_GROUPS, 'section' => 'Community'],

                ['route' => 'learn.admin.community', 'label' => 'Moderation', 'icon' => self::ICON_CHAT, 'section' => 'Community'],

                ['route' => 'learn.admin.broadcasts', 'label' => 'Broadcasts', 'icon' => self::ICON_BROADCAST, 'section' => 'Community'],

                ['route' => 'learn.admin.users', 'label' => 'Portal users', 'icon' => self::ICON_USERS, 'section' => 'Platform'],

                ['route' => 'learn.admin.activity-logs', 'label' => 'Activity log', 'icon' => 'clipboard-document-check', 'section' => 'Platform'],

                ['route' => 'learn.admin.settings', 'label' => 'Settings', 'icon' => self::ICON_SETTINGS, 'section' => 'Platform'],

                ['route' => 'learn.dashboard', 'label' => 'Student view', 'icon' => self::ICON_STUDENT, 'section' => 'Preview'],

                ['route' => 'learn.notifications', 'label' => 'Notifications', 'icon' => self::ICON_BELL],

            ['route' => 'learn.profile', 'label' => 'My profile', 'icon' => 'user-circle', 'section' => 'Account'],

            ]);

        }



        return self::filter($auth, $user, [

            ['route' => 'learn.dashboard', 'label' => 'Dashboard', 'icon' => self::ICON_DASHBOARD],

            ['route' => 'learn.mock-exams', 'label' => 'Mock exams', 'icon' => self::ICON_EXAM],

            ['route' => 'learn.jamb', 'label' => 'JAMB past Q', 'icon' => self::ICON_BOOK, 'section' => 'Past questions'],
            ['route' => 'learn.post-utme', 'label' => 'Post-UTME past Q', 'icon' => self::ICON_PAST, 'section' => 'Past questions'],
            ['route' => 'learn.scholarship', 'label' => 'Scholarship past Q', 'icon' => self::ICON_BOOK, 'section' => 'Past questions'],
            ['route' => 'learn.neco', 'label' => 'NECO past Q', 'icon' => self::ICON_BOOK, 'section' => 'Past questions'],
            ['route' => 'learn.waec', 'label' => 'WAEC past Q', 'icon' => self::ICON_BOOK, 'section' => 'Past questions'],

            ['route' => 'learn.results', 'label' => 'My results', 'icon' => self::ICON_RESULTS],

            ['route' => 'learn.materials', 'label' => 'Materials', 'icon' => self::ICON_DOWNLOAD],

            ['route' => 'learn.community', 'label' => 'Community', 'icon' => self::ICON_CHAT],

            ['route' => 'learn.study-groups', 'label' => 'Study groups', 'icon' => self::ICON_GROUPS],

            ['route' => 'learn.billing', 'label' => 'Plans & billing', 'icon' => self::ICON_PAYMENT],

            ['route' => 'learn.payments', 'label' => 'Payments', 'icon' => self::ICON_RECEIPT],

            ['route' => 'learn.notifications', 'label' => 'Notifications', 'icon' => self::ICON_BELL],

            ['route' => 'learn.profile', 'label' => 'My profile', 'icon' => 'user-circle', 'section' => 'Account'],

        ]);

    }



    /**

     * @param  list<array{route: string, label: string, icon: string, section?: string}>  $items

     * @return list<array{route: string, label: string, icon: string, section?: string}>

     */

    protected static function filter(PortalAuthorizationService $auth, PortalUser $user, array $items): array

    {

        return array_values(array_filter(

            $items,

            fn (array $item) => $auth->canAccessRoute($user, $item['route'])

        ));

    }



    /** Heroicon outline names (blade-ui-kit/blade-heroicons) */

    private const ICON_DASHBOARD = 'home';



    private const ICON_EXAM = 'clipboard-document-list';



    private const ICON_BOOK = 'book-open';



    private const ICON_QUESTION = 'question-mark-circle';



    private const ICON_PAST = 'building-library';



    private const ICON_PAYMENT = 'credit-card';

    private const ICON_RECEIPT = 'banknotes';



    private const ICON_GROUPS = 'user-group';



    private const ICON_CHAT = 'chat-bubble-left-right';



    private const ICON_BROADCAST = 'megaphone';



    private const ICON_BELL = 'bell';



    private const ICON_USERS = 'users';



    private const ICON_SETTINGS = 'cog-6-tooth';



    private const ICON_STUDENT = 'academic-cap';



    private const ICON_RESULTS = 'document-chart-bar';



    private const ICON_DOWNLOAD = 'arrow-down-tray';

}

