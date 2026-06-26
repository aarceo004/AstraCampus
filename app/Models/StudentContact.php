<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class StudentContact extends Model { protected $fillable=['student_id','mobile_no','email','telephone_no','is_primary']; protected $casts=['is_primary'=>'boolean']; }
