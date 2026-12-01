<?php

namespace App\Models;

use App\Helpers\FilenameFormatHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToFranchise;

class Subject extends Model
{
    use HasFactory, BelongsToFranchise;

    protected $table = 'subjects';

    // protected static function booted()
    // {
    //     static::saving(function ($subject) {
    //         // Automatically sync portal names with base names if they are changed
    //         if ($subject->isDirty('firstname')) {
    //             $subject->portal_firstname = $subject->firstname;
    //         }
    //         if ($subject->isDirty('lastname')) {
    //             $subject->portal_lastname = $subject->lastname;
    //         }
    //     });
    // }
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'firstname',
        'lastname',
        'portal_firstname',
        'portal_lastname',
        'title',
        'salutation',
        'ts_subjectkey',
        'ts_job_id',
        'ts_folder_id',
        'ts_subject_id',
        'external_subject_id',
        'is_locked',
        'is_deleted',
    ];

    public function folder(){
        return $this->belongsTo('App\Models\Folder', 'ts_folder_id', 'ts_folder_id');
    }

    public function job(){
        return $this->belongsTo('App\Models\Job', 'ts_job_id', 'ts_job_id');
    }

    public function images(){
        return $this->hasOne('App\Models\Image', 'keyvalue', 'ts_subjectkey')->orderBy('is_primary', 'desc');
    }

    public function attachedsubjects(){
        return $this->hasMany('App\Models\FolderSubject', 'ts_subject_id', 'ts_subject_id');
    }

    public function getFilename(string $format): string
    {
        $options = [
            'subjects' => $this->id,
            'folders' => $this->folder->id,
            'seasons' => $this->folder->job()->first()->seasons()->first()->id,
        ];
        return FilenameFormatHelper::applyFormat($format, $options);
    }
    
    /**
     * Placeholders of the given filename format that have no value for this subject.
     */
    public function missingFilenameFields(string $format): array
    {
        $folder = $this->folder;
        $season = $folder?->job?->seasons;
        return FilenameFormatHelper::emptyFields($format, [
            'subjects' => $this->id,
            'folders' => $folder?->id,
            'seasons' => $season?->id,
        ], ['subjects' => $this->getAttributes()]);
    }

    //Proofing
    public function proofingChangelogs(){
        return $this->hasMany('App\Models\ProofingChangelog', 'keyvalue', 'ts_subjectkey'); 
    }
}
