<?php

namespace Tests;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Mata kuliah bersama yang dipakai SectionFactory bila section dibuat tanpa mata kuliah eksplisit.
     */
    protected function defaultCourse(): Course
    {
        return Course::query()->oldest('id')->first() ?? Course::factory()->create();
    }

    /**
     * Daftarkan mahasiswa ke mata kuliah (default: mata kuliah bersama).
     */
    protected function enrollIn(User $student, ?Course $course = null): Course
    {
        $course ??= $this->defaultCourse();
        $course->enroll($student);

        return $course;
    }

    /**
     * Jadikan dosen pengampu mata kuliah (default: mata kuliah bersama).
     */
    protected function assignLecturer(User $lecturer, ?Course $course = null): Course
    {
        $course ??= $this->defaultCourse();
        $course->lecturers()->syncWithoutDetaching([$lecturer->id => ['role' => Course::ROLE_LECTURER, 'joined_at' => now()]]);

        return $course;
    }
}
