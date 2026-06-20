<?php

namespace App\Notifications;

class AttendanceAlertNotification extends ParentPortalNotification
{
    public function __construct(
        string $title,
        string $message,
        public int $studentId,
        public string $attendanceDate,
    ) {
        parent::__construct($title, $message, 'attendance');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return array_merge(parent::toArray($notifiable), [
            'student_id' => $this->studentId,
            'attendance_date' => $this->attendanceDate,
        ]);
    }
}
