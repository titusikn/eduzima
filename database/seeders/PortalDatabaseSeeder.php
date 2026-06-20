<?php

namespace Database\Seeders;

use App\Portal\Enums\PortalExamType;
use App\Portal\Enums\PortalProductType;
use App\Portal\Enums\PortalQuestionDifficulty;
use App\Portal\Enums\PortalQuestionType;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalDepartment;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalFaculty;
use App\Portal\Models\PortalPlan;
use App\Portal\Models\PortalProduct;
use App\Portal\Models\PortalUniversity;
use App\Portal\Models\PortalUser;
use App\Portal\Services\PortalCbtExamService;
use App\Portal\Services\PortalPaymentService;
use App\Portal\Services\PortalPostUtmeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PortalDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PortalUser::query()->updateOrCreate(
            ['email' => 'super@cbtportal.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => PortalUserRole::SuperAdmin,
                'status' => PortalUserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        PortalUser::query()->updateOrCreate(
            ['email' => 'admin@cbtportal.test'],
            [
                'name' => 'Super Admin (legacy)',
                'password' => Hash::make('password'),
                'role' => PortalUserRole::SuperAdmin,
                'status' => PortalUserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        PortalUser::query()->updateOrCreate(
            ['email' => 'cbtadmin@cbtportal.test'],
            [
                'name' => 'CBT Administrator',
                'password' => Hash::make('password'),
                'role' => PortalUserRole::CbtAdministrator,
                'status' => PortalUserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        PortalUser::query()->updateOrCreate(
            ['email' => 'support@cbtportal.test'],
            [
                'name' => 'Student Support',
                'password' => Hash::make('password'),
                'role' => PortalUserRole::StudentSupport,
                'status' => PortalUserStatus::Active,
                'email_verified_at' => now(),
            ]
        );

        PortalUser::query()->updateOrCreate(
            ['email' => 'student@cbtportal.test'],
            [
                'name' => 'Demo Student',
                'password' => Hash::make('password'),
                'role' => PortalUserRole::Student,
                'status' => PortalUserStatus::Active,
                'target_exam' => 'jamb',
                'email_verified_at' => now(),
            ]
        );

        $paymentService = app(PortalPaymentService::class);

        foreach ([
            ['slug' => 'jamb-mock', 'name' => 'JAMB Mock', 'sort' => 1, 'fee' => 1000],
            ['slug' => 'waec-mock', 'name' => 'WAEC Mock', 'sort' => 2, 'fee' => 1000],
            ['slug' => 'neco-mock', 'name' => 'NECO Mock', 'sort' => 3, 'fee' => 1000],
            ['slug' => 'post-utme-mock', 'name' => 'Post-UTME Mock', 'sort' => 4, 'fee' => 1500],
            ['slug' => 'scholarship-mock', 'name' => 'Scholarship Mock', 'sort' => 5, 'fee' => 2000],
        ] as $cat) {
            $category = PortalExamCategory::query()->firstOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name'], 'is_active' => true, 'sort_order' => $cat['sort'], 'access_fee' => $cat['fee']]
            );
            $paymentService->saveCategoryFee($category, (float) $cat['fee']);
        }

        $jambCategory = PortalExamCategory::query()->where('slug', 'jamb-mock')->first();

        $subjectNames = ['Mathematics', 'English', 'Physics', 'Chemistry', 'Biology', 'Economics', 'Government'];
        $subjects = [];
        foreach ($subjectNames as $i => $name) {
            $subjects[$name] = PortalExamSubject::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }

        $products = [
            ['code' => 'mock_exam', 'type' => PortalProductType::MockExam, 'name' => 'CBT Mock Examinations', 'sort' => 1],
            ['code' => 'jamb_past', 'type' => PortalProductType::JambPast, 'name' => 'JAMB Past Questions', 'sort' => 2],
            ['code' => 'post_utme_past', 'type' => PortalProductType::PostUtmePast, 'name' => 'Post-UTME Past Questions', 'sort' => 3],
            ['code' => 'community', 'type' => PortalProductType::CommunityPremium, 'name' => 'Student Community', 'sort' => 4],
        ];

        foreach ($products as $item) {
            $product = PortalProduct::query()->firstOrCreate(
                ['code' => $item['code']],
                [
                    'type' => $item['type'],
                    'name' => $item['name'],
                    'description' => config("cbt_portal.modules.{$item['code']}.description"),
                    'is_active' => true,
                    'sort_order' => $item['sort'],
                ]
            );

            PortalPlan::query()->firstOrCreate(
                ['product_id' => $product->id, 'name' => 'Monthly Access'],
                [
                    'billing_cycle' => 'monthly',
                    'price' => match ($item['code']) {
                        'mock_exam' => 2500,
                        'jamb_past' => 3500,
                        'post_utme_past' => 3000,
                        default => 1500,
                    },
                    'currency' => 'NGN',
                    'duration_days' => 30,
                    'is_active' => true,
                    'sort_order' => 1,
                ]
            );
        }

        $examService = app(PortalCbtExamService::class);
        $math = $subjects['Mathematics'];

        $demoQuestions = [
            [
                'body' => 'What is the value of $2^3 + 3^2$?',
                'type' => PortalQuestionType::Formula,
                'options' => ['8', '17', '18', '35'],
                'correct' => 'B',
            ],
            [
                'body' => 'Solve for x: $2x + 5 = 15$',
                'type' => PortalQuestionType::Formula,
                'options' => ['3', '5', '7', '10'],
                'correct' => 'B',
            ],
            [
                'body' => 'The square root of 144 is:',
                'type' => PortalQuestionType::Text,
                'options' => ['10', '11', '12', '14'],
                'correct' => 'C',
            ],
            [
                'body' => 'If $\\frac{3}{4}$ of a number is 18, the number is:',
                'type' => PortalQuestionType::Formula,
                'options' => ['12', '18', '24', '36'],
                'correct' => 'C',
            ],
            [
                'body' => 'What is 15% of 200?',
                'type' => PortalQuestionType::Text,
                'options' => ['20', '25', '30', '35'],
                'correct' => 'C',
            ],
        ];

        foreach ($demoQuestions as $i => $q) {
            $examService->saveQuestion([
                'subject_id' => $math->id,
                'body' => $q['body'],
                'question_type' => $q['type']->value,
                'difficulty' => PortalQuestionDifficulty::Medium->value,
                'marks' => 1,
                'sort_order' => $i + 1,
                'options' => [
                    ['label' => 'A', 'body' => $q['options'][0]],
                    ['label' => 'B', 'body' => $q['options'][1]],
                    ['label' => 'C', 'body' => $q['options'][2]],
                    ['label' => 'D', 'body' => $q['options'][3]],
                ],
                'correct_label' => $q['correct'],
                'explanation' => 'Review basic arithmetic and algebra.',
            ]);
        }

        $demoPack = PortalExamPack::query()->where('slug', 'jamb-math-mock-demo')->first();
        $examService->savePack([
            'category_id' => $jambCategory?->id,
            'subject_id' => $math->id,
            'exam_type' => PortalExamType::Mock->value,
            'title' => 'JAMB Mathematics Mock — Demo (free)',
            'slug' => 'jamb-math-mock-demo',
            'description' => 'Free demo — no payment required. Paid JAMB mocks require billing access.',
            'instructions' => 'Answer all questions. Do not switch tabs. Fullscreen is required.',
            'duration_minutes' => 15,
            'questions_to_serve' => 5,
            'max_attempts' => 3,
            'retake_period_hours' => 0,
            'pass_mark' => 50,
            'warning_limit' => 3,
            'auto_submit_on_warnings' => true,
            'require_fullscreen' => true,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'is_published' => true,
            'requires_entitlement' => false,
        ], $demoPack);

        $demoPack = PortalExamPack::query()->where('slug', 'jamb-math-mock-demo')->first();
        if ($demoPack) {
            PortalQuestion::query()
                ->where('subject_id', $math->id)
                ->whereNull('pack_id')
                ->limit(5)
                ->update(['pack_id' => $demoPack->id]);
            $examService->syncPackStats($demoPack->fresh());
        }

        $paidPack = PortalExamPack::query()->where('slug', 'jamb-math-mock-paid')->first();
        $examService->savePack([
            'category_id' => $jambCategory?->id,
            'subject_id' => $math->id,
            'exam_type' => PortalExamType::Mock->value,
            'title' => 'JAMB Mathematics Mock — Full',
            'slug' => 'jamb-math-mock-paid',
            'description' => 'Requires JAMB Mock access payment (₦1,000).',
            'duration_minutes' => 30,
            'questions_to_serve' => 5,
            'max_attempts' => 2,
            'pass_mark' => 50,
            'warning_limit' => 3,
            'is_published' => true,
            'requires_entitlement' => true,
        ], $paidPack);

        PortalExamPack::query()->firstOrCreate(
            ['slug' => 'jamb-math-demo-2024'],
            [
                'subject_id' => $math->id,
                'exam_type' => PortalExamType::Jamb,
                'title' => 'JAMB Mathematics Demo Pack 2024',
                'description' => 'Legacy past-question pack placeholder.',
                'year' => 2024,
                'duration_minutes' => 45,
                'is_published' => false,
                'requires_entitlement' => false,
            ]
        );

        $past = app(\App\Portal\Services\PortalPastQuestionService::class);
        foreach ([2023, 2024] as $year) {
            $pack = $past->ensureJambPack($year, $math->id);
            $jambSamples = [
                [
                    'body' => "JAMB {$year}: If log₁₀(x) = 2, find x.",
                    'options' => ['10', '100', '1000', '10000'],
                    'correct' => 'B',
                    'explanation' => 'log₁₀(x) = 2 means x = 10² = 100.',
                ],
                [
                    'body' => "JAMB {$year}: The sum of angles in a triangle is?",
                    'options' => ['90°', '180°', '270°', '360°'],
                    'correct' => 'B',
                    'explanation' => 'The interior angles of any triangle sum to 180°.',
                ],
                [
                    'body' => "JAMB {$year}: Solve 3x − 7 = 14.",
                    'options' => ['5', '6', '7', '8'],
                    'correct' => 'C',
                    'explanation' => '3x = 21, therefore x = 7.',
                ],
            ];
            foreach ($jambSamples as $sample) {
                $past->savePastQuestion($year, [
                    'subject_id' => $math->id,
                    'body' => $sample['body'],
                    'explanation' => $sample['explanation'],
                    'question_type' => 'text',
                    'difficulty' => 'medium',
                    'marks' => 1,
                    'options' => [
                        ['label' => 'A', 'body' => $sample['options'][0]],
                        ['label' => 'B', 'body' => $sample['options'][1]],
                        ['label' => 'C', 'body' => $sample['options'][2]],
                        ['label' => 'D', 'body' => $sample['options'][3]],
                    ],
                    'correct_label' => $sample['correct'],
                ]);
            }
        }

        $postUtme = app(PortalPostUtmeService::class);
        $english = $subjects['English'];

        $universitySeed = [
            ['code' => 'UNILAG', 'name' => 'University of Lagos', 'faculties' => [
                ['name' => 'Faculty of Science', 'departments' => ['Mathematics', 'Physics']],
                ['name' => 'Faculty of Engineering', 'departments' => ['Computer Engineering', 'Mechanical Engineering']],
            ]],
            ['code' => 'UNN', 'name' => 'University of Nigeria, Nsukka', 'faculties' => [
                ['name' => 'Faculty of Physical Sciences', 'departments' => ['Mathematics', 'Computer Science']],
            ]],
            ['code' => 'FUTO', 'name' => 'Federal University of Technology, Owerri', 'faculties' => [
                ['name' => 'School of Engineering', 'departments' => ['Electrical Engineering', 'Mechanical Engineering']],
            ]],
            ['code' => 'LASU', 'name' => 'Lagos State University', 'faculties' => [
                ['name' => 'Faculty of Science', 'departments' => ['Mathematics', 'Biology']],
            ]],
            ['code' => 'UNIPORT', 'name' => 'University of Port Harcourt', 'faculties' => [
                ['name' => 'Faculty of Science', 'departments' => ['Mathematics', 'Chemistry']],
            ]],
            ['code' => 'RSUST', 'name' => 'Rivers State University', 'faculties' => [
                ['name' => 'Faculty of Science', 'departments' => ['Mathematics', 'Physics']],
            ]],
        ];

        foreach ($universitySeed as $i => $uniData) {
            $university = $postUtme->saveUniversity([
                'name' => $uniData['name'],
                'code' => $uniData['code'],
                'description' => "Post-UTME past questions for {$uniData['name']}.",
                'sort_order' => $i + 1,
            ], PortalUniversity::query()->where('code', $uniData['code'])->first());

            foreach ($uniData['faculties'] as $j => $facData) {
                $faculty = $postUtme->saveFaculty([
                    'university_id' => $university->id,
                    'name' => $facData['name'],
                    'sort_order' => $j + 1,
                ], PortalFaculty::query()
                    ->where('university_id', $university->id)
                    ->where('slug', Str::slug($facData['name']))
                    ->first());

                foreach ($facData['departments'] as $k => $deptName) {
                    $department = $postUtme->saveDepartment([
                        'faculty_id' => $faculty->id,
                        'name' => $deptName,
                        'sort_order' => $k + 1,
                    ], PortalDepartment::query()
                        ->where('faculty_id', $faculty->id)
                        ->where('slug', Str::slug($deptName))
                        ->first());

                    foreach ([2023, 2024] as $year) {
                        foreach ([$math, $english] as $subject) {
                            $samples = [
                                [
                                    'body' => "{$uniData['code']} {$year} Post-UTME ({$deptName}): If 2x + 4 = 12, find x.",
                                    'options' => ['2', '4', '6', '8'],
                                    'correct' => 'B',
                                    'explanation' => '2x = 8, therefore x = 4.',
                                ],
                                [
                                    'body' => "{$uniData['code']} {$year}: Choose the correct spelling.",
                                    'options' => ['Accomodation', 'Accommodation', 'Acommodation', 'Acomodation'],
                                    'correct' => 'B',
                                    'explanation' => 'Accommodation has double c and double m.',
                                ],
                            ];

                            foreach ($samples as $sample) {
                                if ($subject->id === $math->id && str_contains($sample['body'], 'spelling')) {
                                    continue;
                                }
                                if ($subject->id === $english->id && str_contains($sample['body'], '2x + 4')) {
                                    continue;
                                }

                                $postUtme->savePostUtmeQuestion(
                                    $university->id,
                                    $faculty->id,
                                    $department->id,
                                    $year,
                                    [
                                        'subject_id' => $subject->id,
                                        'body' => $sample['body'],
                                        'explanation' => $sample['explanation'],
                                        'question_type' => 'text',
                                        'difficulty' => 'medium',
                                        'marks' => 1,
                                        'options' => [
                                            ['label' => 'A', 'body' => $sample['options'][0]],
                                            ['label' => 'B', 'body' => $sample['options'][1]],
                                            ['label' => 'C', 'body' => $sample['options'][2]],
                                            ['label' => 'D', 'body' => $sample['options'][3]],
                                        ],
                                        'correct_label' => $sample['correct'],
                                    ],
                                );
                            }
                        }
                    }
                }
            }
        }

        $this->command?->info('Portal seeded.');
        $this->command?->info('  Super Admin:       super@cbtportal.test / password');
        $this->command?->info('  CBT Admin:         cbtadmin@cbtportal.test / password');
        $this->command?->info('  Student:           student@cbtportal.test / password');
        $this->command?->info('  Demo mock exam:    /learn/mock-exams');
        $this->command?->info('  JAMB past Q:       /learn/jamb');
        $this->command?->info('  Post-UTME:         /learn/post-utme');

        $community = app(\App\Portal\Services\PortalCommunityService::class);
        $student = PortalUser::query()->where('email', 'student@cbtportal.test')->first();

        if ($student) {
            foreach ([
                ['category' => 'question', 'title' => 'How do I manage time during JAMB CBT?', 'body' => 'I always run out of time on Mathematics. Any tips from those who scored 70%+?'],
                ['category' => 'study_tip', 'title' => 'Use past questions in timed blocks', 'body' => 'I practice 40 questions in 45 minutes daily. It helped my speed a lot before Post-UTME.'],
                ['category' => 'experience', 'title' => 'My UNILAG Post-UTME experience', 'body' => 'The exam was mostly English comprehension and basic maths. Stay calm and read instructions carefully.'],
                ['category' => 'idea', 'title' => 'Weekly study group challenge', 'body' => 'What if we pick one JAMB subject each week and share our best resources here?'],
            ] as $sample) {
                $community->createPost($student, $sample);
            }
        }

        $this->command?->info('  Community:         /learn/community');

        $groups = app(\App\Portal\Services\PortalStudyGroupService::class);

        if ($student) {
            $seedGroups = [
                ['name' => 'JAMB 2027 Aspirants', 'exam_focus' => 'JAMB', 'description' => 'Preparing together for JAMB 2027 — share materials and mock exam tips.'],
                ['name' => 'Medical Students', 'exam_focus' => 'Medical', 'description' => 'Biology, Chemistry, and UTME prep for medicine aspirants.'],
                ['name' => 'Engineering Group', 'exam_focus' => 'Engineering', 'description' => 'Mathematics, Physics, and problem-solving for engineering courses.'],
                ['name' => 'UNILAG Aspirants', 'exam_focus' => 'UNILAG', 'description' => 'JAMB + UNILAG Post-UTME preparation and past question sharing.'],
            ];

            foreach ($seedGroups as $seed) {
                $group = $groups->createGroup($student, array_merge($seed, [
                    'visibility' => 'public',
                    'max_members' => 50,
                ]));

                $groups->saveNote($student, $group, [
                    'title' => 'Welcome note',
                    'body' => "Welcome to {$group->name}! Share PDFs, DOCX, PPT slides, images, videos, and study notes here.",
                ]);
            }
        }

        $this->command?->info('  Study groups:      /learn/study-groups');
    }
}
