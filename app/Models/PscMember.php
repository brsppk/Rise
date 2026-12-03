<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use OwenIt\Auditing\Contracts\Auditable;

class PscMember extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasUuids;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'psc_members';
    

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'psc_id', 'submission_id', 'instance_id', 'beneficiary_name','member_cnic','cnic_expiry',
        'member_no', 'member_key', 'member_id', 'member_type', 'head_flag',
        'member_name', 'relationship', 'gender', 'age', 'dob', 'disability',
        'disease', 'schooling', 'edu_level', 'male_flag', 'female_flag', 'dependent_flag',
        'school_not_going_child', 'comment', 'created_by'
    ];

    protected $casts = [
        'dob' => 'date',
        'cnic_expiry' => 'date',
        'age' => 'integer',
        'male_flag' => 'boolean',
        'female_flag' => 'boolean',
        'dependent_flag' => 'boolean',
        'school_not_going_child' => 'boolean',
        'deleted_at' => 'datetime',
    ];


    public function psc()
    {
        return $this->belongsTo(Psc::class, 'psc_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getRelationshipTextAttribute()
    {
        $relationships = [
            1 => 'Head of Family',
            2 => 'Husband / Wife',
            3 => 'Son / Daughter',
            4 => 'Grandson / Granddaughter',
            5 => 'Mother / Father',
            6 => 'Sister / Brother',
            7 => 'Nephew / Niece',
            8 => 'Daughter-in-law / Son-in-law',
            9 => 'Sister-in-law / Brother-in-law',
            10 => 'Mother-in-law / Father-in-law',
            11 => 'Grandmother / Grandfather',
            12 => 'Uncle / Aunt',
            13 => 'Servant',
        ];

        return $relationships[$this->relationship] ?? $this->relationship;
    }

    public function getGenderTextAttribute()
    {
        $genders = [
            1 => 'Male',
            2 => 'Female',
        ];

        return $genders[$this->gender] ?? $this->gender;
    }
}
