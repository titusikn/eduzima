<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\View\View;

class StudentIdCardController extends Controller
{
    public function __invoke(Student $student): View
    {
        $this->authorize('view', $student);

        return view('admin.students.id-card', [
            'student' => $student->load(['section.schoolClass', 'school']),
        ]);
    }
}
