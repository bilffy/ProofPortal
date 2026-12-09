<?php

namespace App\Http\Controllers\Proofing;

use App\Http\Controllers\Controller;
use App\Services\Proofing\ProofingChangelogService;
use App\Services\Proofing\EncryptDecryptService;
use App\Services\Proofing\StatusService;
use App\Services\Proofing\SeasonService;
use App\Services\Proofing\SchoolService;
use Illuminate\Support\Facades\Session;
use App\Services\Proofing\JobService;
use App\Services\Proofing\TimestoneTableService;
use App\Helpers\ActivityLogHelper;
use App\Helpers\Constants\LogConstants;
use Illuminate\Http\Request;
use App\Models\FranchiseUser;
use App\Models\JobUser;
use App\Models\FolderUser;
use Illuminate\Support\Facades\Http;
use App\Helpers\SchoolContextHelper;
use Illuminate\Support\Facades\URL;
use App\Jobs\SyncImagesToProd02;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Auth;

class ProofingJobController extends Controller
{
    protected $jobService;
    protected $franchiseCode;
    protected $encryptDecryptService;
    protected $schoolService;
    protected $statusService;
    protected $seasonService;
    protected $proofingChangelogService;
    protected $timestoneTableService;

    public function __construct(JobService $jobService, SchoolService $schoolService, EncryptDecryptService $encryptDecryptService, StatusService $statusService, SeasonService $seasonService, ProofingChangelogService $proofingChangelogService, TimestoneTableService $timestoneTableService)
    {

        $this->jobService = $jobService;
        $this->encryptDecryptService = $encryptDecryptService;
        $this->schoolService = $schoolService;
        $this->statusService = $statusService;
        $this->seasonService = $seasonService;
        $this->proofingChangelogService = $proofingChangelogService;
        $this->timestoneTableService = $timestoneTableService;
    }

    private function getDecryptData($hash){
        return $this->encryptDecryptService->decryptStringMethod($hash);
    }

    public function openJob(Request $request)
    {
        if(empty($request->query('jobKey')) && Session::has('selectedJob')){
                $selectedJob = session('selectedJob');
        }else{
            $jobKey = $request->query('jobKey');
            if(isset($jobKey)){
                $rootUserId = Auth::id();
                ActivityLogHelper::log(LogConstants::JOB_OPENED, [
                    'jobkey' => $this->getDecryptData($jobKey),
                ], $rootUserId);
                $selectedJob = $this->jobService->getJobByJobKey($this->getDecryptData($jobKey))->first(); 
            }else{
                return redirect()->route('proofing');
            }
        }

        if (!$selectedJob) {
            abort(404); 
        }

        if ($selectedJob->job_status_id == $this->statusService->archived) {
            abort(403, 'This job has been archived and is no longer accessible.');
        }

        $selectedSeason = $this->seasonService->getSeasonByTimestoneSeasonId($selectedJob->ts_season_id)->first();
    
        // Store session data
        session([
            'selectedJob' => $selectedJob,
            'selectedSeason' => $selectedSeason,
            'openJob' => true
        ]);
    
        // Save session
        session()->save(); 
   
        if(empty($request->query('jobKey')) && Session::has('selectedJob')){
            return redirect()->route('proofing');
        }else{
            // Return JSON response instead of redirecting
            return response()->json([
                'success' => true,
                'message' => 'Job opened successfully.',
                'redirectUrl' => URL::signedRoute('proofing.dashboard', ['hash' => $this->encryptDecryptService->encryptStringMethod($selectedJob->ts_jobkey)]),
                'approvedSubjectChangesCount' => Session::get('approvedSubjectChangesCount'),
                'awaitApprovalSubjectChangesCount' => Session::get('awaitApprovalSubjectChangesCount')
            ]);
        }
    }
    
    public function closeJob()
    {
        $message = session()->pull('message');

        Session::forget([
            'selectedJob',
            'selectedSeason',
            'openJob',
            'approvedSubjectChangesCount',
            'awaitApprovalSubjectChangesCount'
        ]);
        Session::save();

        // \Log::info('Session cleared for Job closure:', [
        //     'selectedJob' => session('selectedJob'),
        //     'selectedSeason' => session('selectedSeason'),
        //     'openJob' => session('openJob'),
        //     'approvedCount' => session('approvedSubjectChangesCount'),
        //     'pendingCount' => session('awaitApprovalSubjectChangesCount'),
        // ]);

        if ($message) {
            session()->flash('message', $message);
        }

        return redirect()->route('proofing');
    }

    public function archive(Request $request)
    {
        $selectedJob = $this->jobService->getJobById($this->getDecryptData($request->input('job'))); 
        
        if (!$selectedJob) {
            abort(404);  
        }

        $result = $this->jobService->updateJobStatus($selectedJob->ts_job_id, $this->statusService->archived);

        if(Session::has('selectedJob') && Session::has('selectedSeason')){
            return redirect()->route('dashboard.closeJob')
            ->with('message', 'The Job "' . $selectedJob->ts_jobname . '" has been archived.');
        }
    
        return response()->json([
            'message' => 'The Job "' . $selectedJob->ts_jobname . '" has been archived.'
        ]);
    }

    public function restore(Request $request)
    {
        $selectedJob = $this->jobService->getJobById($this->getDecryptData($request->input('job'))); 

        if (!$selectedJob) {
            abort(404); 
        }

        $result = $this->jobService->updateJobStatus($selectedJob->ts_job_id, $this->statusService->active);
        return response()->json([
            'message' => 'The Job "' . $selectedJob->ts_jobname . '" has been restored.'
        ]);
    }

    public function toggleArchived(Request $request)
    {
        $includeArchived = filter_var($request->get('includeArchived'), FILTER_VALIDATE_BOOLEAN);
        $schoolId = SchoolContextHelper::getSchool()?->id;
        $franchiseCode = Auth::user()->getSchoolOrFranchiseDetail()->alphacode;
        $activeSyncJobs = $this->jobService->toggleArchivedJobs($franchiseCode, $schoolId, $includeArchived);
        return response()->json(['data' => $activeSyncJobs]);
    }
    
    public function deleteJob(Request $request)
    {
        $selectedJob = $this->jobService->getJobById($this->getDecryptData($request->input('job'))); 

        if (!$selectedJob) {
            abort(404); 
        }
        
        $this->jobService->deleteJob($selectedJob->ts_jobkey);
        if(Session::has('selectedJob') && Session::has('selectedSeason')){
            return redirect()->route('dashboard.closeJob')
                         ->with('message', 'The Job "' . $selectedJob->ts_jobname . '" has been deleted.');
        }
        return response()->json('Job Deleted');
    }  

    public function proxySyncJob(Request $request)
    {
        $jobKey = $this->getDecryptData($request->input('jobKey'));
        \Log::info('Proxy sync started', ['jobKey' => $jobKey]);
        $selectedJob = $this->jobService->getJobByJobKey($jobKey)->first();

        // Job already exists: skip the sync and only assign it to the logged-in user.
        // Deleted jobs are NOT skipped: they fall through to the full re-sync,
        // which purges the old data and re-activates the job.
        if ($selectedJob && $selectedJob->job_status_id != $this->statusService->deleted) {
            JobUser::firstOrCreate([
                'user_id'   => Auth::id(),
                'ts_job_id' => $selectedJob->ts_job_id
            ]);
            \Log::info('Proxy sync skipped, job exists; assigned to user', ['jobKey' => $jobKey, 'user_id' => Auth::id()]);

            // Archived jobs are not opened: list it under Archived Jobs and stay on the page
            if ($selectedJob->job_status_id == $this->statusService->archived) {
                $this->jobService->updateJobData($jobKey, 'show_proofing', 1);

                return response()->json([
                    'success'  => true,
                    'existing' => true,
                    'archived' => true
                ]);
            }

            return response()->json(['success' => true, 'existing' => true]);
        }

        $baseUrl = config('services.bpsync.url');
    
        try {
            $client = Http::withOptions(['verify' => config('services.bpsync.verify_ssl', true)])->timeout(60); // Increased timeout for sync
    
            $jobResponse = null;
            $folderResponse = null;

            // Re-activate if deleted: purge old data and reset status BEFORE calling
            // the sync service, so it no longer sees the job as deleted.
            $wasDeleted = $selectedJob && $selectedJob->job_status_id == $this->statusService->deleted;
            if ($wasDeleted) {
                $tsFolderIds = $selectedJob->folders()->pluck('ts_folder_id')->toArray();
                $tsJobId     = $selectedJob->ts_job_id;
                $tsJobKey    = $selectedJob->ts_jobkey;
                ActivityLogHelper::log(LogConstants::JOB_STATUS_CHANGED, [
                    'jobkey' => $jobKey,
                    'status' => $this->statusService->none
                ], Auth::id());
                $this->jobService->updateJobData($jobKey, 'job_status_id', $this->statusService->none);
                if (!empty($tsFolderIds)) {
                    DB::table('subjects')->whereIn('ts_folder_id', $tsFolderIds)->delete();
                    DB::table('folder_subjects')->whereIn('ts_folder_id', $tsFolderIds)->delete();
                    DB::table('images')->where('ts_job_id', $tsJobId)->delete();
                    DB::table('changelogs')->where('ts_jobkey', $tsJobKey)->delete();
                }
                $this->jobService->updateJobData($jobKey, 'ts_jobSchoolName', null);
                $this->jobService->updateJobData($jobKey, 'ts_jobPhotoDate', null);
                DB::table('group_positions')->where('ts_jobkey', $tsJobKey)->delete();
                $selectedJob->folders()->delete();
                $selectedJob->refresh();
                \Log::info('Deleted job reset before sync', ['jobKey' => $jobKey]);
            }

            $hasContent = $selectedJob ? ($selectedJob->folders()->exists() || $selectedJob->subjects()->exists()) : false;

            if ($hasContent || $wasDeleted) {
                $this->jobService->updateJobData($jobKey, 'force_sync', 1);
            }
            
            $jobResponse = $client->get("{$baseUrl}/jobs/sync/{$jobKey}");
            \Log::info('jobs/sync response', [
                'jobKey' => $jobKey,
                'url'    => "{$baseUrl}/jobs/sync/{$jobKey}",
                'status' => $jobResponse->status(),
                'body'   => $jobResponse->body(),
            ]);

            // The sync service has no data for this job: the TNJ has not been uploaded yet.
            if ($jobResponse->successful()
                && stripos((string) data_get($jobResponse->json(), 'result.original.message', ''), 'Nothing to sync') !== false
            ) {
                // Put a job we had just reset back to deleted so it can be retried
                if ($wasDeleted) {
                    $this->jobService->updateJobData($jobKey, 'job_status_id', $this->statusService->deleted);
                }
                \Log::warning('Proxy sync: nothing to sync, TNJ not uploaded', ['jobKey' => $jobKey]);

                return response()->json([
                    'success'     => false,
                    'tnj_missing' => true,
                    'message'     => 'Please upload the tnj and sync after it completed.',
                ]);
            }

            if ($jobResponse->successful()) {
                // IMPORTANT: Fetch the newly created job
                $selectedJob = $this->jobService->getJobByJobKey($jobKey)->first();
            }

            if ($selectedJob) {
                // Stamp the job with the school currently open in this franchise
                // session. Sync Job / Open Job is only reachable from within an
                // active school context (ProofingSeasonController::openSeason()
                // requires one to even load this page), so school_context-sid
                // reliably identifies which school this synced job belongs to.
                $currentSchool = SchoolContextHelper::getCurrentSchoolContext();
                if ($currentSchool && (int) $selectedJob->school_id !== (int) $currentSchool->id) {
                    $this->jobService->updateJobData($jobKey, 'school_id', $currentSchool->id);
                    \Log::info('Job school_id set from school context', [
                        'jobKey' => $jobKey,
                        'school_id' => $currentSchool->id,
                    ]);
                    $selectedJob->refresh();
                }

                // Only set default proof timeline dates when not already configured
                $selectedJob->refresh();
                $proofDateDefaults = [
                    'proof_start' => Carbon::now()->addDays(20)->setTime(9, 0, 0),
                    'proof_warning' => Carbon::now()->addDays(25)->setTime(9, 0, 0),
                    'proof_due' => Carbon::now()->addDays(30)->setTime(9, 0, 0),
                ];
                foreach ($proofDateDefaults as $column => $defaultDate) {
                    if (empty($selectedJob->$column)) {
                        $this->jobService->updateJobData($jobKey, $column, $defaultDate);
                    }
                }
                // $this->jobService->updateJobData($jobKey, 'proof_catchup', Carbon::now()->addDays(40)->setTime(9, 0, 0));
                \Log::info('Proof date updated', ['jobKey' => $jobKey]);
                $this->jobService->updateJobData($jobKey, 'show_proofing', 1);
            }

            $folderResponse = $client->get("{$baseUrl}/folders/sync/{$jobKey}");
            
            \Log::info('Sync responses', [
                'jobKey' => $jobKey,
                'job_status' => $jobResponse?->status(),
                'folder_status' => $folderResponse?->status(),
                'folder_body' => $folderResponse?->body()
            ]);

            // Assign user to job and folders if the job exists
            if ($selectedJob) {
                $userId = Auth::id();
                // Map User to Job
                JobUser::firstOrCreate([
                    'user_id'   => $userId,
                    'ts_job_id' => $selectedJob->ts_job_id
                ]);
        
                // Map User to Folders
                $folderIds = $selectedJob->folders()->pluck('ts_folder_id');
                foreach ($folderIds as $folderId) {
                    FolderUser::firstOrCreate([
                        'user_id'      => $userId,
                        'ts_folder_id' => $folderId
                    ]);
                }
            }
    
            // Validate sync success
            if ($selectedJob && $folderResponse?->successful()) {
                
                \Log::info("Dispatching SyncImagesToProd02 for Job: $jobKey");
                SyncImagesToProd02::dispatch($jobKey);
    
                return response()->json([
                    'success' => true,
                    'jobs'    => $jobResponse?->json(),
                    'folders' => $folderResponse->json(),
                ]);
            }
    
            return response()->json([
                'success'        => false,
                'message'        => 'Sync completed but record could not be verified.',
                'job_status'     => $jobResponse?->status(),
                'folder_status'  => $folderResponse?->status(),
            ], 502);
    
        } catch (\Throwable $e) {
            \Log::error('Proxy sync failed', ['jobKey' => $jobKey, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Internal server error'], 500);
        }
    }
}
