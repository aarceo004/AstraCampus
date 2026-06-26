<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class Guardian extends Model { protected $fillable=['student_id','guardian_type','full_name','relationship','contact_no','email','address','occupation','is_portal_allowed']; protected $casts=['is_portal_allowed'=>'boolean']; }
