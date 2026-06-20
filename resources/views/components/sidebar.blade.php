@php
    $user = auth()->user();

    $navItems = [
        ['type' => 'link', 'route' => 'platform.dashboard', 'label' => 'Platform', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'roles' => ['super-admin'], 'permission' => 'schools.view'],
        ['type' => 'link', 'route' => 'platform.schools', 'label' => 'Schools', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'roles' => ['super-admin'], 'permission' => 'schools.manage'],
        ['type' => 'link', 'route' => 'platform.plans', 'label' => 'SaaS Plans', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'roles' => ['super-admin'], 'permission' => 'billing.manage'],
        ['type' => 'link', 'route' => 'platform.billing', 'label' => 'Platform Billing', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'roles' => ['super-admin'], 'permission' => 'schools.manage'],
        ['type' => 'link', 'route' => 'platform.broadcasts', 'label' => 'Email Broadcasts', 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 'roles' => ['super-admin'], 'permission' => 'schools.manage'],
        ['type' => 'link', 'route' => 'platform.scheduler', 'label' => 'Scheduled Jobs', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'roles' => ['super-admin'], 'permission' => 'schools.manage'],
        ['type' => 'link', 'route' => 'platform.activity-log', 'label' => 'Activity Log', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01', 'roles' => ['super-admin'], 'permission' => 'schools.manage'],
        ['type' => 'link', 'route' => 'admin.dashboard', 'label' => 'School Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'roles' => ['super-admin', 'school-admin']],
        ['type' => 'link', 'route' => 'admin.teachers.index', 'label' => 'Teachers', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'roles' => ['super-admin', 'school-admin'], 'permission' => 'teachers.view'],
        ['type' => 'link', 'route' => 'admin.students.index', 'label' => 'Students', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824 2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222', 'roles' => ['super-admin', 'school-admin'], 'permission' => 'students.view'],
        ['type' => 'link', 'route' => 'admin.parents.index', 'label' => 'Parents', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'roles' => ['super-admin', 'school-admin'], 'permission' => 'parents.view'],
        [
            'type' => 'dropdown',
            'label' => 'Academic Menu',
            'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'academic.view',
            'children' => [
                ['route' => 'admin.academic', 'label' => 'Academic Management', 'active' => 'admin.academic*'],
                ['route' => 'admin.timetable', 'label' => 'Timetable Builder', 'active' => 'admin.timetable*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'Results Menu',
            'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'results.view',
            'children' => [
                ['route' => 'admin.results.index', 'label' => 'Result Management', 'active' => 'admin.results*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'E-Learning',
            'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'cbt.view',
            'children' => [
                ['route' => 'admin.learning', 'label' => 'CBT & E-Learning', 'active' => 'admin.learning*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'Communications',
            'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'communications.view',
            'children' => [
                ['route' => 'admin.communications', 'label' => 'Communications', 'active' => 'admin.communications*'],
                ['route' => 'admin.notifications', 'label' => 'Notifications', 'active' => 'admin.notifications*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'Attendance',
            'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'attendance.view',
            'children' => [
                ['route' => 'admin.attendance', 'label' => 'Attendance Management', 'active' => 'admin.attendance*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'Hostel',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'hostel.view',
            'children' => [
                ['route' => 'admin.hostel', 'label' => 'Hostel Management', 'active' => 'admin.hostel*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'Finance',
            'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'roles' => ['super-admin', 'school-admin'],
            'permission' => 'fees.view',
            'children' => [
                ['route' => 'admin.finance', 'label' => 'Finance Management', 'active' => 'admin.finance*'],
            ],
        ],
        [
            'type' => 'dropdown',
            'label' => 'Admission Menu',
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            'roles' => ['super-admin', 'school-admin'],
            'children' => [
                ['route' => 'admin.admissions', 'label' => 'Admissions', 'active' => 'admin.admissions*'],
                ['route' => 'admin.admissions.settings', 'label' => 'Admission Settings', 'active' => 'admin.admissions.settings'],
                ['route' => 'admin.portal-settings', 'label' => 'Portal Settings', 'active' => 'admin.portal-settings'],
            ],
        ],
        ['type' => 'link', 'route' => 'admin.billing', 'label' => 'My subscription', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'roles' => ['school-admin'], 'permission' => 'billing.view'],
        ['type' => 'link', 'route' => 'admin.billing', 'label' => 'School subscription', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'roles' => ['super-admin'], 'permission' => 'billing.manage'],
        ['type' => 'link', 'route' => 'admin.school-settings', 'label' => 'School Settings', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'roles' => ['super-admin', 'school-admin'], 'permission' => 'settings.manage'],
        ['type' => 'link', 'route' => 'admin.users.index', 'label' => 'Users & Roles', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'roles' => ['super-admin', 'school-admin'], 'permission' => 'users.view'],
        ['type' => 'link', 'route' => 'teacher.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'roles' => ['teacher']],
        ['type' => 'link', 'route' => 'teacher.attendance', 'label' => 'Attendance', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'roles' => ['teacher'], 'permission' => 'attendance.manage'],
        ['type' => 'link', 'route' => 'teacher.results.index', 'label' => 'Results', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'roles' => ['teacher'], 'permission' => 'results.view'],
        ['type' => 'link', 'route' => 'teacher.learning', 'label' => 'CBT & E-Learning', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'roles' => ['teacher'], 'permission' => 'cbt.view'],
        ['type' => 'link', 'route' => 'teacher.homework', 'label' => 'Homework', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'roles' => ['teacher']],
        ['type' => 'link', 'route' => 'teacher.timetable', 'label' => 'Timetable', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'roles' => ['teacher'], 'permission' => 'academic.view'],
        ['type' => 'link', 'route' => 'teacher.students.index', 'label' => 'Students', 'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824 2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222', 'roles' => ['teacher'], 'permission' => 'students.view'],
        ['type' => 'link', 'route' => 'teacher.notifications', 'label' => 'Notifications', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'roles' => ['teacher']],
        ['type' => 'link', 'route' => 'teacher.profile', 'label' => 'My Profile', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'roles' => ['teacher']],
        ['type' => 'link', 'route' => 'parent.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'roles' => ['parent']],
        ['type' => 'link', 'route' => 'parent.attendance', 'label' => 'Attendance', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'roles' => ['parent'], 'permission' => 'attendance.view'],
        ['type' => 'link', 'route' => 'parent.results', 'label' => 'Results', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'roles' => ['parent'], 'permission' => 'results.view'],
        ['type' => 'link', 'route' => 'parent.fees', 'label' => 'Fees', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'roles' => ['parent'], 'permission' => 'fees.view'],
        ['type' => 'link', 'route' => 'parent.homework', 'label' => 'Homework & E-Learning', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'roles' => ['parent']],
        ['type' => 'link', 'route' => 'parent.notifications', 'label' => 'Notifications', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'roles' => ['parent']],
        ['type' => 'link', 'route' => 'student.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'roles' => ['student']],
        ['type' => 'link', 'route' => 'student.homework', 'label' => 'Homework', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'roles' => ['student']],
        ['type' => 'link', 'route' => 'student.learning', 'label' => 'E-Learning', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'roles' => ['student'], 'permission' => 'cbt.take'],
        ['type' => 'link', 'route' => 'student.notifications', 'label' => 'Notifications', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'roles' => ['student'], 'permission' => 'communications.view'],
        ['type' => 'link', 'route' => 'student.timetable', 'label' => 'My Timetable', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'roles' => ['student'], 'permission' => 'academic.view'],
        ['type' => 'link', 'route' => 'student.results', 'label' => 'My Results', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'roles' => ['student'], 'permission' => 'results.view'],
        ['type' => 'link', 'route' => 'accountant.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'roles' => ['accountant']],
        ['type' => 'link', 'route' => 'accountant.finance', 'label' => 'Finance', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'roles' => ['accountant'], 'permission' => 'fees.view'],
    ];

    $canShow = function (array $item) use ($user): bool {
        if (! $user || ! $user->hasAnyRole($item['roles'] ?? [])) {
            return false;
        }

        if (! empty($item['permission']) && ! $user->can($item['permission'])) {
            return false;
        }

        return true;
    };

    $linkActive = function (string $route): bool {
        return request()->routeIs($route.'*') || request()->routeIs(str_replace('.index', '.*', $route));
    };
@endphp

<aside class="fixed inset-y-0 left-0 z-50 flex w-64 max-w-[85vw] flex-col border-r border-slate-200 bg-white shadow-xl transition-transform duration-300 ease-in-out dark:border-slate-800 dark:bg-slate-900 lg:translate-x-0"
       :class="$store.layout.sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex h-16 items-center justify-between gap-2 border-b border-slate-200 px-4 dark:border-slate-800">
        <x-school-brand size="md" class="min-w-0 flex-1" />
        <button type="button"
                @click="$store.layout.closeSidebar()"
                class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
                aria-label="Close menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto p-4">
        @foreach($navItems as $item)
            @if(! $canShow($item))
                @continue
            @endif

            @if($item['type'] === 'link')
                <a href="{{ route($item['route']) }}"
                   @click="$store.layout.closeSidebar()"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ $linkActive($item['route']) ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @elseif($item['type'] === 'dropdown')
                @php
                    $dropdownActive = collect($item['children'])->contains(fn ($child) => request()->routeIs($child['active']));
                @endphp
                <div x-data="{ open: {{ $dropdownActive ? 'true' : 'false' }} }">
                    <button type="button"
                            @click="open = !open"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ $dropdownActive ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/></svg>
                        <span class="flex-1 text-left">{{ $item['label'] }}</span>
                        <svg class="h-4 w-4 shrink-0 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" x-collapse class="mt-1 space-y-0.5 pl-4">
                        @foreach($item['children'] as $child)
                            <a href="{{ route($child['route']) }}"
                               @click="$store.layout.closeSidebar()"
                               class="flex items-center gap-2 rounded-lg py-2 pl-7 pr-3 text-sm transition {{ request()->routeIs($child['active']) ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ request()->routeIs($child['active']) ? 'bg-indigo-600' : 'bg-slate-300 dark:bg-slate-600' }}"></span>
                                {{ $child['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>
</aside>
