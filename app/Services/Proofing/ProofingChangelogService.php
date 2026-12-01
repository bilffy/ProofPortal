<?php

namespace App\Services\Proofing;
use App\Models\ProofingChangelog;
use App\Services\Proofing\FolderService;
use App\Services\Proofing\SubjectService;
use App\Services\Proofing\FolderSubjectService;
use App\Services\Proofing\ProofingDescriptionService;
use App\Services\Proofing\EncryptDecryptService;
use App\Services\Proofing\StatusService;
use Illuminate\Support\Facades\Config;
use App\Models\Folder;
use Illuminate\Support\Carbon;
use Auth;

class ProofingChangelogService
{    
    protected $folderService;
    protected $subjectService;
    protected $proofingDescriptionService;
    protected $encryptDecryptService;
    protected $statusService;
    protected $folderSubjectService;

    protected function getGroupPositionService()
    {
        return app(GroupPositionService::class);
    }


    public function __construct(FolderService $folderService, SubjectService $subjectService, ProofingDescriptionService $proofingDescriptionService, StatusService $statusService, EncryptDecryptService $encryptDecryptService, FolderSubjectService $folderSubjectService)
    {
        $this->folderService = $folderService;
        $this->subjectService = $subjectService;
        $this->proofingDescriptionService = $proofingDescriptionService;
        $this->encryptDecryptService = $encryptDecryptService;
        $this->statusService = $statusService;
        $this->folderSubjectService = $folderSubjectService;
    }

    public function getAllProofingChangelogFolder($jobkey, $folderkey)
    {
        return ProofingChangelog::with('issue')->where([['ts_jobkey',$jobkey],['keyvalue', $folderkey]]);
    }

    public function getAllProofingChangelogBySubjectkey($subjectkey)
    {
        return ProofingChangelog::with(['statuses', 'user:id,firstname,lastname'])->where('keyvalue', $subjectkey);
    }

    /**
     * Lightweight per-subject change flags for validate-people thumbnails.
     * Avoids loading full changelog rows in Blade.
     *
     * @return \Illuminate\Support\Collection<string, array{has_awaiting_approval: bool}>
     */
    public function getSubjectChangeFlagsByJobKey(string $tsJobKey, int $awaitingApprovalStatusId)
    {
        return ProofingChangelog::query()
            ->where('ts_jobkey', $tsJobKey)
            ->select('keyvalue', 'approvalStatus')
            ->get()
            ->groupBy('keyvalue')
            ->map(fn ($group) => [
                'has_awaiting_approval' => $group->contains('approvalStatus', $awaitingApprovalStatusId),
            ]);
    }

    public function deleteChangelog($changelogIdsToDelete)
    {
        return ProofingChangelog::whereIn('id', $changelogIdsToDelete)->delete();
    }

    public function getGroupPositionData($folderKey, $proofingIssueID, $status)
    {
        return ProofingChangelog::where([
            ['keyorigin', 'Folder'],
            ['keyvalue', $folderKey],
            ['issue_id', $proofingIssueID],
            ['resolved_status_id', $status]
        ])->orderBy('change_datetime', 'desc')->select('change_to', 'notes')
        ->first();
    }

    public function subjectChangedFolderCount($id){
        return ProofingChangelog::where([
            ['change_from', 'Folder From: '.$id]
        ])
        ->count();
    }

    public function getSubjectChangedFolderCountsByFolderIds($folderIds)
    {
        $folderIds = collect($folderIds)->filter()->unique()->values();
        if ($folderIds->isEmpty()) {
            return collect();
        }

        $changeFromValues = $folderIds->map(fn ($id) => 'Folder From: ' . $id);

        return ProofingChangelog::whereIn('change_from', $changeFromValues)
            ->selectRaw('change_from, COUNT(*) as cnt')
            ->groupBy('change_from')
            ->pluck('cnt', 'change_from');
    }

    public function approveProofingChangelogById($id)
    {
        $proofingChangelog = ProofingChangelog::find($id);
        $proofingChangelog->resolved_status_id = $this->statusService->active;
        $proofingChangelog->approvalStatus = $this->statusService->approved;
        $proofingChangelog->decision_datetime = Carbon::now();
        $proofingChangelog->save();
        return;
    }

    public function rejectProofingChangelogById($id)
    {
        $proofingChangelog = ProofingChangelog::find($id);
        $proofingChangelog->resolved_status_id = $this->statusService->inactive;
        $proofingChangelog->approvalStatus = $this->statusService->rejected;
        $proofingChangelog->decision_datetime = Carbon::now();
        $proofingChangelog->save();
        return;
    }

    public function modifyProofingChangelogById($id)
    {
        $proofingChangelog = ProofingChangelog::find($id);
        $proofingChangelog->resolved_status_id = $this->statusService->active;
        $proofingChangelog->approvalStatus = $this->statusService->modified;
        $proofingChangelog->decision_datetime = Carbon::now();
        $proofingChangelog->save();
        return;
    }

    public function approveSchoolNameChangelogById($id)
    {
        $proofingChangelog = ProofingChangelog::find($id);
        $proofingChangelog->user_id = Auth::user()->id;
        $proofingChangelog->resolved_status_id = $this->statusService->active;
        $proofingChangelog->approvalStatus = $this->statusService->approved;
        $proofingChangelog->change_datetime = Carbon::now();
        $proofingChangelog->decision_datetime = Carbon::now();
        $proofingChangelog->save();
        return;
    }

    public function modifySchoolNameChangelogById($id, $newSchoolName)
    {
        $proofingChangelog = ProofingChangelog::find($id);
        $proofingChangelog->user_id = Auth::user()->id;
        $proofingChangelog->change_to = $newSchoolName;
        $proofingChangelog->notes = 'School name changed from "' . $proofingChangelog->change_from . '" to "' . $newSchoolName . '"';
        $proofingChangelog->resolved_status_id = $this->statusService->active;
        $proofingChangelog->approvalStatus = $this->statusService->modified;
        $proofingChangelog->user_id = Auth::user()->id;
        $proofingChangelog->change_datetime = Carbon::now();
        $proofingChangelog->decision_datetime = Carbon::now();
        $proofingChangelog->save();
        return;
    }

    public function getAllApprovedFolderGroupChangeByJobKey($jobKey) 
    {
        return ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
            ->where('ts_jobkey', $jobKey)
            ->where('resolved_status_id', $this->statusService->active)
            ->whereIn('issues.issue_name', [
                'FOLDER_NAME_CHANGE',
                'DEPUTY',
                'PRINCIPAL',
                'TEACHER',
                'GROUP_COMMENTS'
            ])
            ->count();
    }

    public function getAllApprovedSubjectChangeByJobKey($jobKey)
    {
        $subjectChanges = ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
            ->with(['user:id,firstname,lastname', 'images'])
            ->join('subjects', 'subjects.ts_subjectkey', '=', 'changelogs.keyvalue')
            ->join('folders', 'folders.ts_folder_id', '=', 'subjects.ts_folder_id')
            ->where([
                ['keyorigin', 'Subject'],
                ['ts_jobkey', $jobKey],
                ['resolved_status_id', $this->statusService->active]
            ])
            ->whereNotNull('subjects.ts_subjectkey')
            ->whereNotNull('folders.ts_folderkey')
            ->select(
                'changelogs.id',
                'subjects.firstname',
                'subjects.lastname',
                'subjects.ts_subjectkey',
                'subjects.ts_subject_id',
                'folders.ts_folderkey',
                'folders.ts_foldername',
                'issues.external_issue_name',
                'changelogs.notes',
                'changelogs.user_id',
                'changelogs.change_from',
                'changelogs.change_datetime'
            )
            ->orderBy('changelogs.change_datetime', 'ASC')
            ->get();

        $schoolNameChange = ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
            // ->with(['user:id,firstname,lastname'])
            ->where([
                ['issues.issue_name', 'SCHOOL_NAME_SPELL'],
                ['ts_jobkey', $jobKey],
                ['resolved_status_id', $this->statusService->active]
            ])
            ->select(
                'issues.external_issue_name',
                'changelogs.id',
                'changelogs.notes',
                'changelogs.change_from',
                'changelogs.change_to',
                'changelogs.user_id',
                'changelogs.change_datetime',
                'changelogs.decision_datetime'
            )
            ->orderBy('changelogs.change_datetime', 'ASC')
            ->get();

        $subjectsFolderList = $this->getAllFolderList($subjectChanges);

        return [
            'subjectsFolderList' => $subjectsFolderList,
            'subjectChanges' => $subjectChanges,
            'schoolNameChange' => $schoolNameChange
        ];

    }

    public function getAllAwaitApprovedSubjectChangeByJobKey($jobKey){
        $subjectChanges = ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
        ->with(['user:id,firstname,lastname', 'images'])
        ->join('subjects', 'subjects.ts_subjectkey', '=', 'changelogs.keyvalue')
        ->join('folders', 'folders.ts_folder_id', '=', 'subjects.ts_folder_id')
        ->where([
            ['keyorigin', 'Subject'],
            ['ts_jobkey', $jobKey],
            ['resolved_status_id', $this->statusService->inactive],
            ['approvalStatus', $this->statusService->awaitingApproval]
        ])
        ->whereNotNull('subjects.ts_subjectkey')
        ->whereNotNull('folders.ts_folderkey')
        ->select(
            'subjects.firstname', 
            'subjects.lastname', 
            'subjects.ts_subjectkey', 
            'subjects.ts_subject_id', 
            'folders.ts_folderkey', 
            'folders.ts_foldername', 
            'issues.external_issue_name', 
            'changelogs.id', 
            'changelogs.notes', 
            'changelogs.change_from',
            'changelogs.change_to',
            'changelogs.user_id', 
            'changelogs.change_datetime'
        )
        ->orderBy('changelogs.change_datetime', 'ASC')
        ->get();

        $schoolNameChange = ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
        ->with(['user:id,firstname,lastname'])
        ->where([
            ['issues.issue_name', 'SCHOOL_NAME_SPELL'],
            ['ts_jobkey', $jobKey],
            ['resolved_status_id', $this->statusService->inactive],
            ['approvalStatus', $this->statusService->awaitingApproval]
        ])
        ->select(
            'issues.external_issue_name', 
            'changelogs.id', 
            'changelogs.notes', 
            'changelogs.change_from',
            'changelogs.change_to',
            'changelogs.user_id', 
            'changelogs.change_datetime'
        )
        ->orderBy('changelogs.change_datetime', 'ASC')
        ->get();

        $subjectsFolderList = $this->getAllFolderList($subjectChanges);

        return [
            'schoolNameChange' => $schoolNameChange,
            'subjectsFolderList' => $subjectsFolderList, 
            'subjectChanges' => $subjectChanges,
            'classFolderKeysById' => $this->buildClassFolderKeysById($subjectChanges),
            'schoolNameChange' => $schoolNameChange,
        ];
    }

    public function getAllFolderList($subjectChanges){
        $subjectsFolderList = [];

        $subjectIds = $subjectChanges->pluck('ts_subject_id')->unique()->values()->all();
        $attachedFoldersBySubject = $this->folderSubjectService->getAttachedFoldersForSubjects($subjectIds);

        foreach ($subjectChanges as $subjectChange) {
            // Initialize array if it doesn't exist
            if (!isset($subjectsFolderList[$subjectChange->ts_subjectkey])) {
                $subjectsFolderList[$subjectChange->ts_subjectkey] = ['names' => [], 'keys' => []];
            }

            // Add the current folder to the list
            $subjectsFolderList[$subjectChange->ts_subjectkey]['names'][] = $subjectChange->ts_foldername;
            $subjectsFolderList[$subjectChange->ts_subjectkey]['keys'][] = $subjectChange->ts_folderkey;

            // Attached folders for the subject, from the batched fetch above
            $attachedFolders = $attachedFoldersBySubject->get($subjectChange->ts_subject_id, collect());

            foreach ($attachedFolders as $attachedFolder) {
                $subjectsFolderList[$subjectChange->ts_subjectkey]['names'][] = $attachedFolder->ts_foldername;
                $subjectsFolderList[$subjectChange->ts_subjectkey]['keys'][] = $attachedFolder->ts_folderkey;
            }

            // Make names and keys unique
            $subjectsFolderList[$subjectChange->ts_subjectkey]['names'] = array_unique($subjectsFolderList[$subjectChange->ts_subjectkey]['names']);
            $subjectsFolderList[$subjectChange->ts_subjectkey]['keys'] = array_unique($subjectsFolderList[$subjectChange->ts_subjectkey]['keys']);
        }
        return $subjectsFolderList;
    }
    
    public function getFolderGeneralChangeByJobKey($jobKey){
        // Latest changelog per folder and issue, for this job only
        // return ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
        //     ->with(['user:id,firstname,lastname'])
        //     ->join('folders', 'folders.ts_folderkey', '=', 'changelogs.keyvalue')
        //     ->whereIn('issues.issue_name', ['FOLDER_NAME_CHANGE', 'GENERAL_ISSUES', 'TEACHER', 'PRINCIPAL', 'DEPUTY', 'GROUP_COMMENTS'])
        //     ->where('changelogs.ts_jobkey', $jobKey)
        //     ->whereNotNull('folders.ts_folderkey')
        //     ->whereIn('changelogs.id', function ($query) use ($jobKey) {
        //         $query->selectRaw('MAX(c2.id)')
        //             ->from('changelogs as c2')
        //             ->where('c2.ts_jobkey', $jobKey)
        //             ->groupBy('c2.keyvalue', 'c2.issue_id');
        //     })
        //     ->orderBy('issues.id', 'ASC')
        //     ->select(
        //         'folders.ts_foldername',
        //         'folders.ts_folderkey',
        //         'issues.external_issue_name',
        //         'changelogs.id',
        //         'changelogs.notes',
        //         'changelogs.user_id',
        //         'changelogs.change_datetime'
        //     )
        //     ->get();

        // PREVIOUS CODE (all changes, not just the latest)
        return ProofingChangelog::join('issues', 'issues.id', '=', 'changelogs.issue_id')
        ->with(['user:id,firstname,lastname'])
        ->join('folders', 'folders.ts_folderkey', '=', 'changelogs.keyvalue')
        ->whereIn('issues.issue_name', ['FOLDER_NAME_CHANGE', 'GENERAL_ISSUES', 'TEACHER', 'PRINCIPAL', 'DEPUTY', 'GROUP_COMMENTS', 'GROUP_MISSING_NAMES', 'SUBJECT_MISSING_NAMES'])
        ->where('ts_jobkey', $jobKey)
        ->whereNotNull('folders.ts_folderkey')
        ->orderBy('issues.id', 'ASC')
        ->select(
            'folders.ts_foldername',
            'folders.ts_folderkey',
            'issues.external_issue_name',
            'changelogs.id',
            'changelogs.notes',
            'changelogs.user_id',
            'changelogs.change_datetime'
        )
        ->get();
    }

    public function getAllChangelogsByJobkeyExceptTraditional($jobkey) {
        return ProofingChangelog::where('notes', 'NOT LIKE', 'Traditional Photo People Row Positions for Folder%')
            ->where('ts_jobkey', $jobkey);
    }    

    public function insertFolderProofingChangeLog($decryptedFolderKey, $issue, $note, $newValue, $issueId = null) {
        // \Log::info('Service insertFolderProofingChangeLog called', [
        //     'folder' => $decryptedFolderKey,
        //     'issue' => $issue,
        //     'note' => $note,
        //     'newValue' => $newValue
        // ]);
        $folderData = $this->folderService->getFolderByKey($decryptedFolderKey)
        ->with(['job' => function($query) {
            $query->select('ts_job_id', 'ts_jobkey'); // Select columns from the jobs table
        }])
        ->select('ts_folderkey', 'ts_job_id', 'ts_foldername', 'id')->first(); // Select columns from the folders table
 
        if (!$folderData || !$folderData->job) {
            \Log::error('Folder data or job missing in insertFolderProofingChangeLog', [
                'folderKey' => $decryptedFolderKey,
                'found' => (bool)$folderData
            ]);
            return;
        }
        $currentValue = '';
        $constants = Config::get('constants');        
        $textValue = ($newValue === "1") ? 'Yes' : (($newValue === "0") ? 'No' : null);
        $isResolved = ($newValue === "1") ? $this->statusService->active : (($newValue === "0") ? $this->statusService->inactive : null);
        $replace = [];
        $issueObject = null;
        if ($issueId) {
            $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionById((int) $issueId, 'id', 'issue_name');
        }
        if (!$issueObject) {
            $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionByDescription($issue, 'id', 'issue_name');
        }
        if (!$issueObject) {
            $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionByIssueName($issue, 'id', 'issue_name');
        }
        $issueName = $issueObject ? $issueObject->issue_name : null;

        switch (true) {
            case $issue === $constants['FOLDER_NAME_CHANGE']:
                $replace = ['CHANGEFROM' => $folderData->ts_foldername, 'CHANGETO' => $newValue];
                $currentValue = $folderData->ts_foldername;
                $isResolved =  $this->statusService->active;
                $keyOrigin =  'Folder';
                $folder = $this->folderService->findFolderId($folderData->id);
                $folder->ts_foldername = $newValue;
                $folder->save();
                break;
            case $issue === $constants['FOLDER_BELONG_SUBJECTS']:
                $replace = ['FOLDER' => $folderData->ts_foldername, 'VALUE' => $textValue];
                $keyOrigin =  'Folder';
                break;
            case $issueName === 'GROUP_COMMENTS' || $issue === $constants['GROUP_COMMENTS']:
                $replace = ['DATA' => $newValue];
                $keyOrigin =  'Group';
                $isResolved = $this->statusService->active;
                break;
            case $issueName === 'GENERAL' || $issue === $constants['GENERAL_ISSUES'] || $issueName === 'SUBJECT_MISSING_NAMES' || $issue === $constants['SUBJECT_MISSING_NAMES']:
                $replace = ['DATA' => $newValue];
                $keyOrigin =  'Folder';
                $isResolved = $this->statusService->active;
                break;
            case $issueName === 'GROUP_MISSING_NAMES' || $issue === $constants['GROUP_MISSING_NAMES']:
                $replace = ['DATA' => $newValue];
                $keyOrigin =  'Group';
                $isResolved = $this->statusService->active;
                break;
            case $issueName === 'GROUP_NAMED' || $issue === $constants['GROUP_NAMED']:
                $replace = ['VALUE' => $textValue];
                $keyOrigin =  'Group';
                break;
            case $issue === $constants['DEPUTY']:
                $folder = $this->folderService->findFolderId($folderData->id);
                if(isset($folder->deputy) && isset($newValue)){
                    $currentValue = $folder->deputy;
                    $replace = ['OLDVALUE' => $currentValue, 'NEWVALUE' => $newValue];
                }elseif(empty($currentValue) && isset($newValue)){
                   $replace = ['VALUE' => $newValue]; 
                }
                $isResolved =  $this->statusService->active;
                $folder->deputy = $newValue;
                $folder->save();
                $keyOrigin =  'Group';
                break;
            case $issue === $constants['TEACHER']:
                $folder = $this->folderService->findFolderId($folderData->id);
                if(isset($folder->teacher) && isset($newValue)){
                    $currentValue = $folder->teacher;
                    $replace = ['OLDVALUE' => $currentValue, 'NEWVALUE' => $newValue];
                }elseif(empty($currentValue) && isset($newValue)){
                   $replace = ['VALUE' => $newValue]; 
                }
                $isResolved =  $this->statusService->active;
                $folder->teacher = $newValue;
                $folder->save();
                $keyOrigin =  'Group';
                break;
            case $issue === $constants['PRINCIPAL']:
                $folder = $this->folderService->findFolderId($folderData->id);
                if(isset($folder->principal) && isset($newValue)){
                    $currentValue = $folder->principal;
                    $replace = ['OLDVALUE' => $currentValue, 'NEWVALUE' => $newValue];
                }elseif(empty($currentValue) && isset($newValue)){
                   $replace = ['VALUE' => $newValue]; 
                }
                $isResolved =  $this->statusService->active;
                $folder->principal = $newValue;
                $folder->save();
                $keyOrigin =  'Group';
                break;
            default:
                $replace = ['VALUE' => $textValue];
                $keyOrigin = 'Folder';
                break;
        }

        $changeNote = str_replace(array_keys($replace), $replace, $note);
        
        // If we still don't have an issueObject (e.g. description lookup failed), try fallback by well-known names
        if (!$issueObject) {
            $constants = Config::get('constants');
            if ($issue === $constants['GROUP_COMMENTS']) {
                $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionByIssueName('GROUP_COMMENTS', 'id');
            } elseif ($issue === $constants['GENERAL_ISSUES']) {
                $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionByIssueName('GENERAL', 'id');
            } elseif ($issue === $constants['GROUP_MISSING_NAMES']) {
                $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionByIssueName('GROUP_MISSING_NAMES', 'id');
            } elseif ($issue === $constants['GROUP_NAMED']) {
                $issueObject = $this->proofingDescriptionService->getAllProofingDescriptionByIssueName('GROUP_NAMED', 'id');
            }
        }

        if (!$issueObject || !$issueObject->id) {
            \Log::error('Cannot insert folder proofing changelog: unresolved issue_id', [
                'issue' => $issue,
                'issueId' => $issueId,
                'folderKey' => $decryptedFolderKey,
                'note' => $changeNote,
            ]);
            return;
        }

        ProofingChangelog::create([
            'ts_jobkey' => $folderData->job->ts_jobkey,
            'keyorigin' => $keyOrigin,
            'keyvalue' => $folderData->ts_folderkey,
            'change_from' => $currentValue,
            'change_to' => $newValue,
            'notes' => $changeNote,
            'user_id' => Auth::user()->id,
            'issue_id' => $issueObject->id,
            'change_datetime' => Carbon::now(),
            'resolved_status_id' => $isResolved
        ]);

        // \Log::info('Proofing change log inserted', [
        //     'folder' => $folderData->ts_folderkey,
        //     'issue' => $issue,
        //     'issue_id' => $issueObject ? $issueObject->id : 0,
        //     'note' => $changeNote
        // ]);
    }

    private function getDecryptData($hash){
        return $this->encryptDecryptService->decryptStringMethod($hash);
    }

    public function insertSubjectProofingChangeLog($data)
    {
        $requestData = collect($data);
        // return $requestData;

        $decryptedSubjectKey = $this->getDecryptData($requestData['subject_key_encrypted']);

        $decryptedFolderKey = '';
        if (!empty($requestData['folder_key_encrypted'])) {
            $decryptedFolderKey = $this->getDecryptData($requestData['folder_key_encrypted']) ?? '';
        }
        
        $folderData = $this->folderService->getFolderByKey($decryptedFolderKey)->select(
            'id','ts_foldername','is_edit_salutation', 'show_prefix_suffix_portraits', 'show_prefix_suffix_groups', 'show_salutation_portraits', 'show_salutation_groups', 'ts_folderkey'
            )->first();
        
        $subjectData = $this->subjectService->getBySubjectKey(
            $decryptedSubjectKey,
            'firstname',
            'lastname',
            'title',
            'salutation',
            'prefix',
            'suffix',
            'ts_subjectkey',
            'ts_job_id',
            'ts_folder_id',
            'id'
        )->with([
            'job' => function ($query) {
                $query->select('ts_job_id', 'ts_jobkey');
            },
            'folder' => function ($query) {
                $query->select('id','ts_folder_id', 'ts_foldername', 'ts_folderkey');
            }
        ])->first();

        if (!$subjectData) return;
   
        $currentValue = $newValue = $approvalStatus = $isResolved = $note = '';
        $result = false;
        $currentfirstname = $subjectData->firstname;
        $currentlastname = $subjectData->lastname;
        $currentsalutation = $subjectData->salutation;
        $currentprefix = $subjectData->prefix;
        $currentsuffix = $subjectData->suffix;
        $message = null;
        $replace = [];
        $responseData = [];
        
        if($requestData->has('issue')){
            $issue = $requestData->get('issue'); // Fallback to what frontend explicitly sent, preventing undefined fatal crash
            if ($currentfirstname != $requestData['new_first_name'] || $currentlastname != $requestData['new_last_name']) {
                $issue = 'SUBJECT_ISSUE_SPELLING';
            }elseif ($subjectData->title != $requestData->get('new_title') || $subjectData->salutation != $requestData['new_salutation']) {
                $issue = 'SUBJECT_ISSUE_JOBTITLE_SALUTATION';
            }elseif ($subjectData->prefix != $requestData->get('new_prefix') || $subjectData->suffix != $requestData['new_suffix']) {
                $issue = 'SUBJECT_ISSUE_PREFIX_SUFFIX';
            }
            $proofingDescription = $this->proofingDescriptionService->getAllProofingDescriptionByIssueName($issue, 'issue_description', 'issue_category_id', 'id');
            // If it couldn't find an issue mapping, safely abort payload
            if (!$proofingDescription) return;
            $issueId = $proofingDescription->id;
        }else{
            $proofingDescription = $this->proofingDescriptionService->getAllProofingDescriptionById($requestData['subjects_questions'], 'issue_description', 'issue_category_id');
            if (!$proofingDescription) return;
            $issueId = $requestData['subjects_questions'];
        }
        $constants = Config::get('constants');
        $description = $proofingDescription->issue_description;
            
        $issue = array_search($description, $constants); 

        if (!$issue) return;
        
        $subject = $this->subjectService->getSubjectById($subjectData->id);
        $groupsName = ProofingChangelog::where([
            ['ts_jobkey', $subjectData->job->ts_jobkey],
            ['keyvalue', $subjectData->folder->ts_folderkey],
            ['notes', 'LIKE', 'Traditional Photo People Row Positions for Folder%']
        ])
        ->select('change_to','id')
        ->orderBy('id', 'DESC')->first();

        // If this is a grid spelling edit, ensure ALL fields are updated on the model before any specific issue logic runs
        if ($requestData->get('issue') === 'grid-spelling') {
            $fieldsToUpdate = [
                'new_first_name' => 'firstname',
                'new_last_name' => 'lastname',
                'new_title' => 'title',
                'new_salutation' => 'salutation',
                'new_prefix' => 'prefix',
                'new_suffix' => 'suffix'
            ];

            $limitExceeded = false;
            foreach ($fieldsToUpdate as $reqKey => $dbKey) {
                if ($requestData->has($reqKey)) {
                    $val = $requestData->get($reqKey);
                    if (is_string($val) && strlen($val) > 128) {
                        $limitExceeded = true;
                        break;
                    }
                    $subject->$dbKey = $val;
                    if ($dbKey === 'firstname') $subject->portal_firstname = $val;
                    if ($dbKey === 'lastname') $subject->portal_lastname = $val;
                }
            }

            if ($limitExceeded) {
                $result = false;
                $message = "Character limit exceeded.";
            } else {
                // Sync with Group Positions and Traditional Tags (JSON-aware replacement)
                if (isset($groupsName)) {
                    $json = json_decode($groupsName->change_to, true);
                    
                    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                        $newFullName = trim(($subject->salutation ? $subject->salutation . ' ' : '') . 
                                           ($subject->prefix ? $subject->prefix . ' ' : '') . 
                                           $subject->firstname . ' ' . 
                                           $subject->lastname . 
                                           ($subject->suffix ? ' ' . $subject->suffix : ''));
                        $newFullName = trim($newFullName);

                        foreach ($json as $rowLabel => &$subjectsInRow) {
                            if (!is_array($subjectsInRow)) continue;
                            foreach ($subjectsInRow as &$entry) {
                                // Format is usually "SUBJECTKEY:NAME" or "SUBJECTKEY:NAME PART"
                                if (strpos($entry, ':') !== false) {
                                    $parts = explode(':', $entry, 2);
                                    if ($parts[0] === $subjectData->ts_subjectkey) {
                                        $entry = $parts[0] . ':' . $newFullName;
                                    }
                                }
                            }
                        }
                        $groupsName->change_to = json_encode($json);
                        $groupsName->save();
                    }
                }
                
                if ($currentfirstname != $subject->firstname || $currentlastname != $subject->lastname) {
                    $this->getGroupPositionService()->updateGroupPosition(
                        $subjectData->job->ts_jobkey, 
                        $subjectData->folder->ts_folderkey, 
                        $currentfirstname, 
                        $currentlastname, 
                        $subject->firstname, 
                        $subject->lastname
                    );
                }
            }
        }

        switch ($issue) {

            case 'SUBJECT_ISSUE_SPELLING':
                if (strlen($requestData['new_first_name']) > 128 || strlen($requestData['new_last_name']) > 128) {
                    $result = false;
                    $message = "Character limit exceeded.";
                } else {
                    $currentValue = "[Firstname: {$currentfirstname}] [Lastname: {$currentlastname}]";
                    $newValue = "[Firstname: {$requestData['new_first_name']}] [Lastname: {$requestData['new_last_name']}]";
                    $approvalStatus = $this->statusService->autoApproved;
                    $isResolved = $this->statusService->active;
                    $note = "{$issue}_NOTE";
                    $replace = [
                        'OLDFIRSTNAME' => $currentfirstname,
                        'OLDLASTNAME' => $currentlastname,
                        'NEWFIRSTNAME' => $requestData['new_first_name'],
                        'NEWLASTNAME' => $requestData['new_last_name']
                    ];
                    $subject->firstname = $requestData['new_first_name'];
                    $subject->lastname = $requestData['new_last_name'];
                    $subject->portal_firstname = $requestData['new_first_name'];
                    $subject->portal_lastname = $requestData['new_last_name'];

                    if (isset($groupsName)) {
                        $json = json_decode($groupsName->change_to, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                            $newFullName = trim(($subject->salutation ? $subject->salutation . ' ' : '') . 
                                               ($subject->prefix ? $subject->prefix . ' ' : '') . 
                                               $subject->firstname . ' ' . 
                                               $subject->lastname . 
                                               ($subject->suffix ? ' ' . $subject->suffix : ''));
                            $newFullName = trim($newFullName);
                            foreach ($json as $rowLabel => &$subjectsInRow) {
                                if (!is_array($subjectsInRow)) continue;
                                foreach ($subjectsInRow as &$entry) {
                                    if (strpos($entry, ':') !== false) {
                                        $parts = explode(':', $entry, 2);
                                        if ($parts[0] === $subjectData->ts_subjectkey) {
                                            $entry = $parts[0] . ':' . $newFullName;
                                        }
                                    }
                                }
                            }
                            $groupsName->change_to = json_encode($json);
                            $groupsName->save();
                        }
                    }

                    $this->getGroupPositionService()->updateGroupPosition($subjectData->job->ts_jobkey, $subjectData->folder->ts_folderkey, $currentfirstname, $currentlastname, $requestData['new_first_name'], $requestData['new_last_name']);
                    
                    try{
                        $result = $subject->save();
                    } catch (\Exception $e) {
                        $message = $e->getMessage();
                        $result = false;
                    }
                }

                if ($result) {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections have been saved. Make another correction or close."),
                            "full_name" => "<strong>{$subject->firstname} {$subject->lastname}</strong >",
                            "alert" => "success"
                    ];
                } else {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections could not be saved. Please try again."),
                            "full_name" => "<strong>{$subject->firstname} {$subject->lastname}</strong >",
                            "alert" => "danger"
                    ];
                }
                break;
            case 'SUBJECT_ISSUE_PICTURE':
                $isResolved = isset($requestData['action']) ? $this->statusService->active : $this->statusService->inactive;
                $approvalStatus = isset($requestData['action']) ? $this->statusService->approved : $this->statusService->awaitingApproval;
                if(!empty($requestData['picture_issue'])){
                    $note = isset($requestData['picture_issue']) ? "{$issue}_EXIST_NOTE" : "{$issue}_NOTEXIST_NOTE";
                    $newValue = $requestData['picture_issue'];
                    $replace = [
                        'FIRSTNAME' => $currentfirstname,
                        'LASTNAME' => $currentlastname,
                        'VALUE' => $requestData['picture_issue'] ?? ''
                    ];
                }else{
                    $note = 'Picture is not of '.$currentfirstname.' '.$currentlastname.'. I\'m not sure who it belongs to.';
                    $newValue = '';
                }
                break;
            case 'SUBJECT_ISSUE_CLASS':
                $currentValue = $decryptedFolderKey ? "Folder From: ".$folderData->id : "Folder From: ".$subjectData->folder->id;
                $newValue = "Folder To: ".$requestData['folder_issue'];
                $isResolved = isset($requestData['action']) ? $this->statusService->active : $this->statusService->inactive;
                $approvalStatus = isset($requestData['action']) ? $this->statusService->approved : $this->statusService->awaitingApproval;
                $newFolder = isset($requestData['folder_issue']) ? $this->folderService->getFolderById($requestData['folder_issue'])->select('ts_foldername')->first() : null;
                $note = isset($requestData['folder_issue']) ? "{$issue}_EXIST_NOTE" : "{$issue}_NOTEXIST_NOTE";
                $replace = [
                    'FIRSTNAME' => $currentfirstname,
                    'LASTNAME' => $currentlastname,
                    'CURRENTFOLDER' => $decryptedFolderKey ? $folderData->ts_foldername : $subjectData->folder->ts_foldername,
                    'NEWFOLDER' => $newFolder->ts_foldername ?? ''
                ];
                break;
            case 'SUBJECT_ISSUE_LEFT_SCHOOL':
                $isResolved = $this->statusService->inactive;  
                $approvalStatus = $this->statusService->awaitingApproval;
                $note = "{$issue}_NOTE";
                $replace = [
                    'FIRSTNAME' => $currentfirstname,
                    'LASTNAME' => $currentlastname,
                    'CURRENTFOLDER' => $decryptedFolderKey ? $folderData->ts_foldername : $subjectData->folder->ts_foldername,
                ];
                break;
            case 'SUBJECT_ISSUE_JOBTITLE_SALUTATION':
                if (strlen($requestData['new_title']) > 128 || strlen($requestData['new_salutation']) > 128) {
                    $result = false;
                    $message = "Character limit exceeded.";
                } else {
                    $currentValue = "[Title: {$subjectData->title}] [Salutation: {$subjectData->salutation}]";
                    $newValue = "[Title: {$requestData['new_title']}] [Salutation: {$requestData['new_salutation']}]";
                    $approvalStatus = $this->statusService->autoApproved;
                    $isResolved = $this->statusService->active;
                    $note = 'SUBJECT_ISSUE_JOBTITLE_SALUTATION_NOTE';
                    $replace = [
                        'TITLEFROM' => $subjectData->title,
                        'SALUTATIONFROM' => $subjectData->salutation,
                        'TITLETO' => $requestData['new_title'],
                        'SALUTATIONTO' => $requestData['new_salutation']
                    ];
                    if ($requestData->has('new_title')) {
                        if ($requestData->get('new_title') !== null) {
                            $titleValue = $requestData->get('new_title');
                        } else {
                            $titleValue = '';
                        }
                    }
                    if ($requestData->has('new_salutation')) {
                        if ($requestData->get('new_salutation') !== null) {
                            $salutationValue = $requestData->get('new_salutation');
                            if (isset($groupsName)) {
                                $json = json_decode($groupsName->change_to, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                                    // Use the updated model values for full name sync
                                    $newFullName = trim(($salutationValue ? $salutationValue . ' ' : '') . 
                                                       ($subject->prefix ? $subject->prefix . ' ' : '') . 
                                                       $subject->firstname . ' ' . 
                                                       $subject->lastname . 
                                                       ($subject->suffix ? ' ' . $subject->suffix : ''));
                                    $newFullName = trim($newFullName);
                                    foreach ($json as $rowLabel => &$subjectsInRow) {
                                        if (!is_array($subjectsInRow)) continue;
                                        foreach ($subjectsInRow as &$entry) {
                                            if (strpos($entry, ':') !== false) {
                                                $parts = explode(':', $entry, 2);
                                                if ($parts[0] === $subjectData->ts_subjectkey) {
                                                    $entry = $parts[0] . ':' . $newFullName;
                                                }
                                            }
                                        }
                                    }
                                    $groupsName->change_to = json_encode($json);
                                    $groupsName->save();
                                }
                            }
                        } else {
                            $salutationValue = '';
                        }
                    }
                    $title = $titleValue ?? $subjectData->title;
                    $salutation = $salutationValue ?? $subjectData->salutation;
                    $subject->title = $title;
                    $subject->salutation = $salutation;
                    try{
                        $result = $subject->save();
                    } catch (\Exception $e) {
                        $message = $e->getMessage();
                        $result = false;
                    }
                }
                if ($result) {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections have been saved. Make another correction or close."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "success"
                    ];
                } else {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections could not be saved. Please try again."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "danger"
                    ];
                }
                break;
            case 'SUBJECT_ISSUE_SALUTATION':
                if (strlen($requestData['new_salutation']) > 128) {
                    $result = false;
                    $message = "Character limit exceeded.";
                } else {
                    $currentValue = "[Salutation: {$subjectData->salutation}]";
                    $newValue = "[Salutation: {$requestData['new_salutation']}]";
                    $approvalStatus = $this->statusService->autoApproved;
                    $isResolved = $this->statusService->active;
                    $note = 'SUBJECT_ISSUE_SALUTATION_NOTE';
                    $replace = [
                        'SALUTATIONFROM' => $subjectData->salutation,
                        'SALUTATIONTO' => $requestData['new_salutation']
                    ];
                    if ($requestData->has('new_salutation')) {
                        if ($requestData->get('new_salutation') !== null) {
                            $salutationValue = $requestData->get('new_salutation');
                            if (isset($groupsName)) {
                                $json = json_decode($groupsName->change_to, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                                    $newFullName = trim(($salutationValue ? $salutationValue . ' ' : '') . 
                                                       ($subject->prefix ? $subject->prefix . ' ' : '') . 
                                                       $subject->firstname . ' ' . 
                                                       $subject->lastname . 
                                                       ($subject->suffix ? ' ' . $subject->suffix : ''));
                                    $newFullName = trim($newFullName);
                                    foreach ($json as $rowLabel => &$subjectsInRow) {
                                        if (!is_array($subjectsInRow)) continue;
                                        foreach ($subjectsInRow as &$entry) {
                                            if (strpos($entry, ':') !== false) {
                                                $parts = explode(':', $entry, 2);
                                                if ($parts[0] === $subjectData->ts_subjectkey) {
                                                    $entry = $parts[0] . ':' . $newFullName;
                                                }
                                            }
                                        }
                                    }
                                    $groupsName->change_to = json_encode($json);
                                    $groupsName->save();
                                }
                            }
                        } else {
                            $salutationValue = '';
                        }
                    }
                    $salutation = $salutationValue ?? $subjectData->salutation;
                    $subject->salutation = $salutation;
                    try{
                        $result = $subject->save();
                    } catch (\Exception $e) {
                        $message = $e->getMessage();
                        $result = false;
                    }
                }
                
                if ($result) {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections have been saved. Make another correction or close."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "success"
                    ];
                } else {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections could not be saved. Please try again."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "danger"
                    ];
                }
                break;
            case 'SUBJECT_ISSUE_JOBTITLE':
                if (strlen($requestData['new_title']) > 128) {
                    $result = false;
                    $message = "Character limit exceeded.";
                } else {
                    $currentValue = "[Title: {$subjectData->title}]";
                    $newValue = "[Title: {$requestData['new_title']}]";
                    $approvalStatus = $this->statusService->autoApproved;
                    $isResolved = $this->statusService->active;
                    $note = 'SUBJECT_ISSUE_JOBTITLE_NOTE';
                    $replace = [
                        'TITLEFROM' => $subjectData->title,
                        'TITLETO' => $requestData['new_title']
                    ];
                    if ($requestData->has('new_title')) {
                        if ($requestData->get('new_title') !== null) {
                            $titleValue = $requestData->get('new_title');
                        } else {
                            $titleValue = '';
                        }
                    }
                    $title = $titleValue ?? $subjectData->title;
                    $subject = $this->subjectService->getSubjectById($subjectData->id);
                    $subject->title = $title;
                    try{
                        $result = $subject->save();
                    } catch (\Exception $e) {
                        $message = $e->getMessage();
                        $result = false;
                    }
                }

                if ($result) {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections have been saved. Make another correction or close."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "success"
                    ];
                } else {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections could not be saved. Please try again."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "danger"
                    ];
                }
                break;
            case 'SUBJECT_ISSUE_PREFIX_SUFFIX':
                if (strlen($requestData['new_prefix']) > 128 || strlen($requestData['new_suffix']) > 128) {
                    $result = false;
                    $message = "Character limit exceeded.";
                } else {
                    $currentValue = "[Prefix: {$subjectData->prefix}] [Suffix: {$subjectData->suffix}]";
                    $newValue = "[Prefix: {$requestData['new_prefix']}] [Suffix: {$requestData['new_suffix']}]";
                    $approvalStatus = $this->statusService->autoApproved;
                    $isResolved = $this->statusService->active;
                    $note = 'SUBJECT_ISSUE_PREFIX_SUFFIX_NOTE';
                    $replace = [
                        'PREFIXFROM' => $subjectData->prefix,
                        'SUFFIXFROM' => $subjectData->suffix,
                        'PREFIXTO' => $requestData['new_prefix'],
                        'SUFFIXTO' => $requestData['new_suffix']
                    ];
                    if ($requestData->has('new_prefix')) {
                        if ($requestData->get('new_prefix') !== null) {
                            $prefixValue = $requestData->get('new_prefix');
                            if(isset($groupsName)){
                                // Perform the string replacement
                                $updatedChangeTo = str_replace(
                                    [$subjectData->prefix],
                                    [$prefixValue],
                                    $groupsName->change_to
                                );
                                // Update the 'change_to' field
                                $groupsName->change_to = $updatedChangeTo;
                                $groupsName->save(); // Save the changes to the database
                            }
                        } else {
                            $prefixValue = '';
                        }
                    }
                    if ($requestData->has('new_suffix')) {
                        if ($requestData->get('new_suffix') !== null) {
                            $suffixValue = $requestData->get('new_suffix');
                            if(isset($groupsName)){
                                // Perform the string replacement
                                $updatedChangeTo = str_replace(
                                    [$subjectData->suffix],
                                    [$suffixValue],
                                    $groupsName->change_to
                                );
                                // Update the 'change_to' field
                                $groupsName->change_to = $updatedChangeTo;
                                $groupsName->save(); // Save the changes to the database
                            }
                        } else {
                            $suffixValue = '';
                        }
                    }
                    $prefix = $prefixValue ?? $subjectData->prefix;
                    $suffix = $suffixValue ?? $subjectData->suffix;
                    $subject->prefix = $prefix;
                    $subject->suffix = $suffix;
                    try{
                        $result = $subject->save();
                    } catch (\Exception $e) {
                        $message = $e->getMessage();
                        $result = false;
                    }
                }
                
                if ($result) {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections have been saved. Make another correction or close."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "success"
                    ];
                } else {
                    $htmlUpdates = [
                            "acknowledge" => __("Corrections could not be saved. Please try again."),
                            "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong >",
                            "alert" => "danger"
                    ];
                }
                break;
            case 'SUBJECT_REMOVE_PICTURE':
                $isResolved = $this->statusService->inactive;
                $approvalStatus = $this->statusService->awaitingApproval;
                $note = 'SUBJECT_REMOVE_PICTURE_NOTE';
                $replace = [
                    'FIRSTNAME' => $currentfirstname,
                    'LASTNAME' => $currentlastname,
                    'FOLDER' => $decryptedFolderKey ? $folderData->ts_foldername : $subjectData->folder->ts_foldername,
                ];
                break;
            case 'SUBJECT_ABSENT':
                $isResolved = $this->statusService->inactive;
                $approvalStatus = $this->statusService->awaitingApproval;
                $note = 'SUBJECT_ABSENT_NOTE';
                $replace = [
                    'FIRSTNAME' => $currentfirstname,
                    'LASTNAME' => $currentlastname,
                    'FOLDER' => $decryptedFolderKey ? $folderData->ts_foldername : $subjectData->folder->ts_foldername,
                ];
                break;
            default:
                break;
        }

        $changeNote = count($replace) > 0 ? str_replace(array_keys($replace), $replace, $constants[$note]) : $note;

        // ONLY INSERT CHANGELOG IF IT IS A VALID ALLOWED CHANGE! (PREVENT CHARACTER LIMIT EXCEED FROM WRITING FLUSHED CORRUPT LOGS!)
        if ($message !== "Character limit exceeded.") {
            try{
                // Use create() (not insert) so model created events run (e.g. active → modified).
                $result = ProofingChangelog::create([
                        'ts_jobkey' => $subjectData->job->ts_jobkey,
                        'keyvalue' => $subjectData->ts_subjectkey,
                        'keyorigin' => 'Subject',
                        'change_from' => $currentValue,
                        'change_to' => $newValue,
                        'user_id' => Auth::user()->id,
                        'notes' => $changeNote,
                        'issue_id' => $issueId,
                        'resolved_status_id' => $isResolved,
                        'change_datetime' => Carbon::now(),
                        'approvalStatus' => $approvalStatus
                    ]);
            } catch (\Exception $e) {
                $message = $e->getMessage();
                $result = false;
            }
        }
                
            if (!isset($htmlUpdates)) {
                $htmlUpdates = [
                    "acknowledge" => $result ? __("The issue has been logged. Make another correction or close.") : __("The issue could not be logged. Please try again."),
                    "full_name" => "<strong>{$currentfirstname} {$currentlastname}</strong>",
                    "alert" => $result ? "success" : "danger"
                ];
            }

        $responseData = [];

        if ($requestData->has('picture_issue')) {
            if ($requestData->get('picture_issue') !== null) {
                $responseData['picture'] = $requestData->get('picture_issue');
            } else {
                $responseData['picture'] = '';
            }
        }
        
        if ($requestData->has('folder_issue')) {
            if ($requestData->get('folder_issue') !== null) {
                $responseData['folder'] = $requestData->get('folder_issue');
            } else {
                $responseData['folder'] = '';
            }
        }
        
        if ($requestData->has('new_title')) {
            if ($requestData->get('new_title') !== null && strlen($requestData['new_title']) <= 128) {
                $responseData['title'] = $requestData->get('new_title');
            } else {
                $responseData['title'] = '';
            }
        }
        
        if ($requestData->has('new_salutation')) {
            if ($requestData->get('new_salutation') !== null && strlen($requestData['new_salutation']) <= 128) {
                $responseData['salutation'] = $requestData->get('new_salutation');
            } else {
                $responseData['salutation'] = '';
            }
        }
        
        if ($requestData->has('new_prefix')) {
            if ($requestData->get('new_prefix') !== null && strlen($requestData['new_prefix']) <= 128) {
                $responseData['prefix'] = $requestData->get('new_prefix');
            } else {
                $responseData['prefix'] = '';
            }
        }
        
        if ($requestData->has('new_suffix')) {
            if ($requestData->get('new_suffix') !== null && strlen($requestData['new_suffix']) <= 128) {
                $responseData['suffix'] = $requestData->get('new_suffix');
            } else {
                $responseData['suffix'] = '';
            }
        }

        // Always add 'resolved_status_id'
        if($approvalStatus === $this->statusService->awaitingApproval || $approvalStatus === 0){
            $responseData['resolved_status_id'] = 1;
        }elseif($approvalStatus === $this->statusService->autoApproved || $approvalStatus === 1){
            $responseData['resolved_status_id'] = 0;
        }
        
        // Re-load the subject to get the most accurate data after all potential updates
        $subject = $this->subjectService->getSubjectById($subjectData->id);
        
        $responseData['first_name'] = trim($subject->firstname ?? '');
        $responseData['last_name'] = trim($subject->lastname ?? '');
        $responseData['title'] = trim($subject->title ?? '');
        $responseData['salutation'] = trim($subject->salutation ?? '');
        $responseData['prefix'] = trim($subject->prefix ?? '');
        $responseData['suffix'] = trim($subject->suffix ?? '');
        
        $responseData['oldfirst_name'] = trim($currentfirstname ?? '');
        $responseData['oldlast_name'] = trim($currentlastname ?? '');
        $responseData['title_old'] = trim($subjectData->title ?? '');
        $responseData['salutation_old'] = trim($currentsalutation ?? '');
        $responseData['prefix_old'] = trim($currentprefix ?? '');
        $responseData['suffix_old'] = trim($currentsuffix ?? '');
        
        $responseData['htmlUpdates'] = $htmlUpdates;

        // Determine feature usage
        $useSalutationPortrait = $decryptedFolderKey ? $folderData->show_salutation_portraits : '';
        $useSalutationGroup = $decryptedFolderKey ? $folderData->show_salutation_groups : '';
        $usePrefixSuffixGroup = $decryptedFolderKey ? $folderData->show_prefix_suffix_groups : '';
        $usePrefixSuffixPortrait = $decryptedFolderKey ? $folderData->show_prefix_suffix_portraits : '';
        
        // Helper arrays for clean concatenation
        $newPartsPortrait = [];
        $oldPartsPortrait = [];
        $newPartsGroup = [];
        $oldPartsGroup = [];

        // Build NEW full name dynamically
        if ($useSalutationPortrait && !empty($responseData['salutation'])) $newPartsPortrait[] = $responseData['salutation'];
        if ($usePrefixSuffixPortrait && !empty($responseData['prefix'])) $newPartsPortrait[] = $responseData['prefix'];
        if (!empty($responseData['first_name'])) $newPartsPortrait[] = $responseData['first_name'];
        if (!empty($responseData['last_name'])) $newPartsPortrait[] = $responseData['last_name'];
        if ($usePrefixSuffixPortrait && !empty($responseData['suffix'])) $newPartsPortrait[] = $responseData['suffix'];

        // Build OLD full name dynamically
        if ($useSalutationPortrait && !empty($currentsalutation)) $oldPartsPortrait[] = $currentsalutation;
        if ($usePrefixSuffixPortrait && !empty($currentprefix)) $oldPartsPortrait[] = $currentprefix;
        if (!empty($currentfirstname)) $oldPartsPortrait[] = $currentfirstname;
        if (!empty($currentlastname)) $oldPartsPortrait[] = $currentlastname;
        if ($usePrefixSuffixPortrait && !empty($currentsuffix)) $oldPartsPortrait[] = $currentsuffix;

        // Build NEW full name dynamically
        if ($useSalutationGroup && !empty($responseData['salutation'])) $newPartsGroup[] = $responseData['salutation'];
        if ($usePrefixSuffixGroup && !empty($responseData['prefix'])) $newPartsGroup[] = $responseData['prefix'];
        if (!empty($responseData['first_name'])) $newPartsGroup[] = $responseData['first_name'];
        if (!empty($responseData['last_name'])) $newPartsGroup[] = $responseData['last_name'];
        if ($usePrefixSuffixGroup && !empty($responseData['suffix'])) $newPartsGroup[] = $responseData['suffix'];

        // Build OLD full name dynamically
        if ($useSalutationGroup && !empty($currentsalutation)) $oldPartsGroup[] = $currentsalutation;
        if ($usePrefixSuffixGroup && !empty($currentprefix)) $oldPartsGroup[] = $currentprefix;
        if (!empty($currentfirstname)) $oldPartsGroup[] = $currentfirstname;
        if (!empty($currentlastname)) $oldPartsGroup[] = $currentlastname;
        if ($usePrefixSuffixGroup && !empty($currentsuffix)) $oldPartsGroup[] = $currentsuffix;

        // Join with single spaces — avoids any double spaces
        $responseData['fullNamePortrait'] = implode(' ', $newPartsPortrait);
        $responseData['fullNameOldPortrait'] = implode(' ', $oldPartsPortrait);
        $responseData['fullNameGroup'] = implode(' ', $newPartsGroup);
        $responseData['fullNameOldGroup'] = implode(' ', $oldPartsGroup);
        $responseData['useSalutationPortrait'] = $useSalutationPortrait;
        $responseData['usePrefixSuffixPortrait'] = $usePrefixSuffixPortrait;
        $responseData['status'] = (bool)$result;

        return $responseData;

    }

    // public function insertGroupProofingChangeLog($jobKey, $folderkey, $data) {
    //     // Retrieve subject IDs and current folder details
    //     $getData = $this->folderService->getSubjectIDByName($folderkey, $data);

    //     // Decode JSON data
    //     $jsonData = json_decode($getData['jsonData'], true);
        
    //     // Insert into ProofingChangelog
    //     ProofingChangelog::create([
    //         'ts_jobkey' => $jobKey,
    //         'keyorigin' => 'Folder',
    //         'keyvalue' => $folderkey,
    //         'change_to' => $getData['jsonformattedResult'],
    //         'user_id' => Auth::user()->id,
    //         'notes' => 'Traditional Photo People Row Positions for Folder "'.$folderkey.'" have been created.',
    //         'issue_id' => $this->proofingDescriptionService->getAllProofingDescriptionByIssueName('TRADITIONAL PHOTO', 'id')->id,
    //         'change_datetime' => Carbon::now(),
    //         'resolved_status_id' => $this->statusService->active
    //     ]);
    //     // Get keys (rowLabels) from jsonData
    //     $rowLabels = array_keys($jsonData);

    //     $this->getGroupPositionService()->deleteGroupPosition($folderkey);
        
    //     // Insert into GroupPosition
    //     foreach ($rowLabels as $rowIndex => $rowLabel) {
    //         // Create a new variable for modified row label
    //         $modifiedRowLabel = 'Absent';

    //         if(count($rowLabels) < 2){
    //             if($rowLabel === 'Row_0'){
    //                 $modifiedRowLabel = 'Back Row';
    //             }
    //         } elseif(count($rowLabels) === 2){
    //             if($rowLabel === 'Row_0'){
    //                 $modifiedRowLabel = 'Back Row';
    //             } elseif($rowLabel === 'Row_1'){
    //                 $modifiedRowLabel = 'Front Row';
    //             }
    //         } elseif(count($rowLabels) > 2){
    //             if($rowLabel === 'Row_0'){
    //                 $modifiedRowLabel = 'Back Row';
    //             } elseif($rowLabel === 'Row_'.(count($rowLabels) - 2)){
    //                 $modifiedRowLabel = 'Front Row';
    //             }  elseif($rowLabel !== 'Absent'){
    //                 $modifiedRowLabel = 'Middle Row '.(count($rowLabels) - 2 - $rowIndex) ;
    //             }
    //         }

    //         foreach ($jsonData[$rowLabel] as $index => $subjectKey) {
    //             $subjectSplit = explode(':' ,$subjectKey);
    //             $this->getGroupPositionService()->createGroupPosition($getData['jobKey'], $folderkey, $subjectSplit[0], $subjectSplit[1], $modifiedRowLabel, count($rowLabels) - $rowIndex, $index + 1);
    //         }
    //     }
    // }

        public function insertGroupProofingChangeLog($jobKey, $folderkey, $data) {
        // Retrieve subject IDs and current folder details
        $getData = $this->folderService->getSubjectIDByName($folderkey, $data);

        // Decode JSON data
        $jsonData = json_decode($getData['jsonData'], true);
        
        // Insert into ProofingChangelog
        ProofingChangelog::create([
            'ts_jobkey' => $jobKey,
            'keyorigin' => 'Folder',
            'keyvalue' => $folderkey,
            'change_to' => $getData['jsonformattedResult'],
            'user_id' => Auth::user()->id,
            'notes' => 'Traditional Photo People Row Positions for Folder "'.$folderkey.'" have been created.',
            'issue_id' => $this->proofingDescriptionService->getAllProofingDescriptionByIssueName('TRADITIONAL PHOTO', 'id')->id,
            'change_datetime' => Carbon::now(),
            'resolved_status_id' => $this->statusService->active
        ]);
        // Get keys (rowLabels) from jsonData
        $rowLabels = array_keys($jsonData);

        // Filter out 'Absent' to calculate the count of actual physical rows
        $physicalRows = array_filter(array_keys($jsonData), function($key) {
            return $key !== 'Absent';
        });
        $totalPhysicalRows = count($physicalRows);

        $this->getGroupPositionService()->deleteGroupPosition($folderkey);
        
        // Insert into GroupPosition
        foreach ($jsonData as $rowLabel => $subjects) {
            $modifiedRowLabel = $rowLabel; // Default
            
            if ($rowLabel === 'Absent') {
                $modifiedRowLabel = 'Absent';
                $sortOrder = $totalPhysicalRows + 1; 
            } else {
                // Extract the numeric index from "Row_X"
                $rowIndex = (int) str_replace('Row_', '', $rowLabel);

                if ($totalPhysicalRows === 1) {
                    $modifiedRowLabel = 'Back Row L-R';
                } elseif ($totalPhysicalRows === 2) {
                    $modifiedRowLabel = ($rowIndex === 0) ? 'Back Row L-R' : 'Front Row L-R';
                } else {
                    // Logic for 3 or more rows
                    if ($rowIndex === 0) {
                        $modifiedRowLabel = 'Back Row L-R';
                    } elseif ($rowIndex === $totalPhysicalRows - 1) {
                        $modifiedRowLabel = 'Front Row L-R';
                    } else {
                        /** * Middle Row Logic: 
                         * Row_1 in a 4-row set becomes "3rd Row"
                         * Row_2 in a 4-row set becomes "2nd Row"
                         * Calculation: (TotalRows - CurrentIndex)
                         */
                        $displayNum = $totalPhysicalRows - $rowIndex;
                        
                        // Optional: Use helper for ordinals (2nd, 3rd)
                        $suffix = ['th','st','nd','rd','th','th','th','th','th','th'];
                        $ext = ($displayNum % 100 >= 11 && $displayNum % 100 <= 13) ? 'th' : $suffix[$displayNum % 10];
                        $modifiedRowLabel = $displayNum . $ext . ' Row';
                    }
                }
                // Sort order: Physical rows usually sort highest number (Back) to lowest (Front)
                $sortOrder = $rowIndex + 1;
            }

            foreach ($subjects as $index => $subjectKey) {
                $subjectSplit = explode(':', $subjectKey);
                $this->getGroupPositionService()->createGroupPosition(
                    $getData['jobKey'], 
                    $folderkey, 
                    $subjectSplit[0], 
                    $subjectSplit[1], 
                    $modifiedRowLabel, 
                    $sortOrder, 
                    $index + 1
                );
            }
        }
    }

    private function buildClassFolderKeysById($subjectChanges)
    {
        $folderIds = collect($subjectChanges)
            ->filter(fn ($change) => ($change->external_issue_name ?? null) === 'Class')
            ->map(function ($change) {
                $from = (string) ($change->change_from ?? '');
                if (!str_starts_with($from, 'Folder From: ')) {
                    return null;
                }

                return (int) trim(substr($from, strlen('Folder From: ')));
            })
            ->filter()
            ->unique()
            ->values();

        if ($folderIds->isEmpty()) {
            return collect();
        }

        return Folder::whereIn('id', $folderIds)->pluck('ts_folderkey', 'id');
    }
}