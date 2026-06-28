<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Student extends Model { protected $fillable=['student_no','first_name','middle_name','last_name','suffix','birth_date','sex','civil_status','nationality','religion','photo_path','student_type','status','portal_user_id','created_by','updated_by']; protected $casts=['birth_date'=>'date']; public function contacts(): HasMany { return $this->hasMany(StudentContact::class); } public function guardians(): HasMany { return $this->hasMany(Guardian::class); } public function addresses(): HasMany { return $this->hasMany(StudentAddress::class); } public function getFullNameAttribute(): string { return trim(implode(' ', array_filter([$this->last_name.',', $this->first_name, $this->middle_name, $this->suffix]))); } }
