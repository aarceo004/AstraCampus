<?php
namespace App\Models; use Illuminate\Database\Eloquent\Model; class StudentAddress extends Model { protected $fillable=['student_id','address_type','address_line','barangay','city','province','zip_code']; }
