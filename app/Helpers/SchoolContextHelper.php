<?php

namespace App\Helpers;

use App\Models\Job;
use Illuminate\Support\Facades\Session;
use App\Models\Franchise;
use App\Models\School;

class SchoolContextHelper
{
    // Fetch list of schools by a given franchise
    public static function getSchoolsByFranchise(Franchise $franchise): mixed
    {
        static $cache = [];

        if (isset($cache[$franchise->id])) {
            return $cache[$franchise->id];
        }

        $schools = School::query()
            ->leftJoin('school_franchises', 'schools.id', '=', 'school_franchises.school_id')
            ->leftJoin('franchises', 'school_franchises.franchise_id', '=', 'franchises.id')
            ->select('schools.*', 'franchises.name as franchise_name')
            ->where('franchises.id', $franchise->id)
            ->orderBy('schools.name', 'ASC');
        
        return $cache[$franchise->id] = $schools->get();
    }
    
    public static function isSchoolContext(): bool
    {
        return Session::has('school_context-sid');
    }

    public static function getCurrentSchoolContext(): School|null
    {
        if (self::isSchoolContext()) {
            $school = School::find(Session::get('school_context-sid'));

            // Stale context (school deleted/missing): clear it so views don't break
            if (!$school) {
                self::removeSchoolContext();
            }

            return $school;
        }
    
        return null;
    }
    
    public static function removeSchoolContext(): void
    {
        // Session::forget('school_context-sid'); //code by chromedia
        Session::forget([
            'school_context-sid',
            'selectedJob',
            'selectedSeason',
            'openJob',
            'approvedSubjectChangesCount',
            'awaitApprovalSubjectChangesCount'
        ]);//code by IT
    }

    /**
     * Retrieves a specific job associated with a school.
     *
     * @param int|null $schoolId The ID of the school. If null, the current school context will be used.
     * @return Job The job associated with the school.
     */
    public static function getSchoolJob($schoolId = null)
    {   
        // $school = is_null($schoolId) ? self::getCurrentSchoolContext() : School::find($schoolId);
        $job = Job::all()->first();

        return $job;
    }

    public static function getSchool()
    {
        $school = self::getCurrentSchoolContext();
        // If no school context is set, get user's school.
        // Otherwise, return null.
        if (null === $school) {
            $user = auth()->user();
            $school = $user->getSchool();
        }
        return $school;
    }
}